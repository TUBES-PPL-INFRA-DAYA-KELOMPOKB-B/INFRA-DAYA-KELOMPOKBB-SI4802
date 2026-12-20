<?php

namespace App\Services;

use App\Models\DuplikatLaporan;
use App\Models\LaporanKerusakan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeteksiDuplikatService
{
    /**
     * Menjalankan deteksi indikasi duplikat untuk laporan tertentu dan menyimpan hasilnya (PBI-41).
     *
     * @return Collection<int, DuplikatLaporan>
     */
    public function deteksiDanSimpan(LaporanKerusakan $laporan): Collection
    {
        $kandidatList = $this->cariKandidat($laporan);

        return DB::transaction(function () use ($laporan, $kandidatList) {
            $savedIds = [];

            foreach ($kandidatList as $item) {
                /** @var LaporanKerusakan $kandidat */
                $kandidat = $item['kandidat'];

                $existing = DuplikatLaporan::where('laporan_id', $laporan->id)
                    ->where('kandidat_laporan_id', $kandidat->id)
                    ->first();

                if ($existing) {
                    // Perbarui skor & alasan tanpa menimpa keputusan peninjauan Admin yang sudah ada
                    $existing->update([
                        'nilai_kemiripan' => $item['nilai_kemiripan'],
                        'jarak_meter' => $item['jarak_meter'],
                        'alasan_indikasi' => $item['alasan_indikasi'],
                    ]);
                    $savedIds[] = $existing->id;
                } else {
                    $record = DuplikatLaporan::create([
                        'laporan_id' => $laporan->id,
                        'kandidat_laporan_id' => $kandidat->id,
                        'nilai_kemiripan' => $item['nilai_kemiripan'],
                        'jarak_meter' => $item['jarak_meter'],
                        'alasan_indikasi' => $item['alasan_indikasi'],
                        'status_peninjauan' => 'belum_ditinjau',
                    ]);
                    $savedIds[] = $record->id;
                }
            }

            // Bersihkan kandidat lama yang belum ditinjau jika sudah tidak memenuhi aturan deteksi
            DuplikatLaporan::where('laporan_id', $laporan->id)
                ->where('status_peninjauan', 'belum_ditinjau')
                ->when(! empty($savedIds), fn ($q) => $q->whereNotIn('id', $savedIds))
                ->when(empty($savedIds), fn ($q) => $q)
                ->delete();

            return DuplikatLaporan::with(['kandidat.kategori', 'kandidat.kelurahan.kecamatan', 'peninjau'])
                ->where('laporan_id', $laporan->id)
                ->orderByDesc('nilai_kemiripan')
                ->get();
        });
    }

    /**
     * Mencari daftar kandidat laporan pembanding yang memenuhi indikator kemiripan (tanpa menyimpan ke DB).
     *
     * @return Collection<int, array{kandidat: LaporanKerusakan, nilai_kemiripan: float, jarak_meter: float|null, alasan_indikasi: string}>
     */
    public function cariKandidat(LaporanKerusakan $laporan): Collection
    {
        $config = config('infradaya.duplikat', []);
        $requireSameCategory = (bool) ($config['require_same_category'] ?? true);
        $radiusMeter = (float) ($config['radius_meter'] ?? 150);
        $maxKelurahanDistance = (float) ($config['max_kelurahan_distance_meter'] ?? 1000);
        $textThreshold = (float) ($config['text_similarity_threshold'] ?? 40.0);
        $minCompositeScore = (float) ($config['min_composite_score'] ?? 35.0);
        $lookbackDays = $config['lookback_days'] ?? 60;
        $excludedStatuses = (array) ($config['excluded_statuses'] ?? ['ditolak']);
        $maxCandidates = (int) ($config['max_candidates'] ?? 10);

        $referenceTime = $laporan->created_at ?? now();

        $query = LaporanKerusakan::with(['kategori', 'kelurahan.kecamatan'])
            ->where('id', '!=', $laporan->id ?? 0)
            ->when(! empty($excludedStatuses), fn ($q) => $q->whereNotIn('status', $excludedStatuses))
            ->when($requireSameCategory && $laporan->kategori_id, fn ($q) => $q->where('kategori_id', $laporan->kategori_id))
            ->when($lookbackDays, fn ($q) => $q->where('created_at', '>=', $referenceTime->copy()->subDays((int) $lookbackDays)));

        $pool = $query->orderByDesc('created_at')->limit(200)->get();

        $thresholds = [
            'require_same_category' => $requireSameCategory,
            'radius_meter' => $radiusMeter,
            'max_kelurahan_distance' => $maxKelurahanDistance,
            'text_threshold' => $textThreshold,
            'min_composite_score' => $minCompositeScore,
        ];

        $results = collect();

        foreach ($pool as $kandidat) {
            $eval = $this->evaluasiPasangan($laporan, $kandidat, $thresholds);

            if ($eval !== null) {
                $results->push($eval);
            }
        }

        return $results
            ->sortByDesc('nilai_kemiripan')
            ->take($maxCandidates)
            ->values();
    }

    /**
     * Memperbarui status peninjauan kandidat duplikat oleh Admin DSDABM (AC-41-06).
     * Hanya mengubah status tinjauan kandidat, tidak menghapus atau menggabungkan laporan.
     */
    public function tinjauKandidat(
        int $duplikatId,
        int $laporanId,
        int $adminId,
        string $statusPeninjauan,
        ?string $catatan = null
    ): DuplikatLaporan {
        $validStatuses = ['belum_ditinjau', 'bukan_duplikat', 'terindikasi_duplikat'];
        if (! in_array($statusPeninjauan, $validStatuses, true)) {
            throw new \InvalidArgumentException('Status peninjauan kandidat duplikat tidak valid.');
        }

        $duplikat = DuplikatLaporan::where('id', $duplikatId)
            ->where('laporan_id', $laporanId)
            ->firstOrFail();

        $duplikat->update([
            'status_peninjauan' => $statusPeninjauan,
            'ditinjau_oleh' => $adminId,
            'ditinjau_at' => now(),
            'catatan_peninjauan' => $catatan ? trim($catatan) : null,
        ]);

        return $duplikat->fresh(['kandidat', 'peninjau']);
    }

    /**
     * Mengevaluasi kesamaan antara laporan utama dan satu laporan kandidat.
     *
     * @return array{kandidat: LaporanKerusakan, nilai_kemiripan: float, jarak_meter: float|null, alasan_indikasi: string}|null
     */
    protected function evaluasiPasangan(
        LaporanKerusakan $laporan,
        LaporanKerusakan $kandidat,
        array $thresholds
    ): ?array {
        $kategoriSama = $laporan->kategori_id && (int) $laporan->kategori_id === (int) $kandidat->kategori_id;
        if ($thresholds['require_same_category'] && ! $kategoriSama) {
            return null;
        }

        $kelurahanSama = $laporan->kelurahan_id && (int) $laporan->kelurahan_id === (int) $kandidat->kelurahan_id;
        $location = $this->hitungMetrikLokasi($laporan, $kandidat, $thresholds['radius_meter']);
        $text = $this->hitungMetrikTeks($laporan, $kandidat, $thresholds['text_threshold']);

        $regionAndTextMatch = $kelurahanSama
            && $text['matches']
            && (! $location['coords_valid'] || $location['jarak_meter'] <= $thresholds['max_kelurahan_distance']);

        if (! $location['lokasi_dekat'] && ! $regionAndTextMatch) {
            return null;
        }

        $finalScore = $this->hitungSkorKomposit(
            $kategoriSama,
            $kelurahanSama,
            $location,
            $text['text_sim'],
            $thresholds['radius_meter']
        );

        if ($finalScore < $thresholds['min_composite_score']) {
            return null;
        }

        return [
            'kandidat' => $kandidat,
            'nilai_kemiripan' => $finalScore,
            'jarak_meter' => $location['jarak_meter'],
            'alasan_indikasi' => $this->susunAlasanIndikasi(
                $kandidat,
                $kategoriSama,
                $kelurahanSama,
                $location,
                $text,
                $thresholds['text_threshold']
            ),
        ];
    }

    /**
     * @return array{coords_valid: bool, jarak_meter: float|null, lokasi_dekat: bool}
     */
    protected function hitungMetrikLokasi(LaporanKerusakan $laporan, LaporanKerusakan $kandidat, float $radiusMeter): array
    {
        $coordsValid = $this->hasValidCoordinates($laporan) && $this->hasValidCoordinates($kandidat);
        if (! $coordsValid) {
            return ['coords_valid' => false, 'jarak_meter' => null, 'lokasi_dekat' => false];
        }

        $jarakMeter = round($this->hitungJarakMeter(
            (float) $laporan->latitude,
            (float) $laporan->longitude,
            (float) $kandidat->latitude,
            (float) $kandidat->longitude
        ), 2);

        return [
            'coords_valid' => true,
            'jarak_meter' => $jarakMeter,
            'lokasi_dekat' => $jarakMeter <= $radiusMeter,
        ];
    }

    /**
     * @return array{judul_sim: float, desc_sim: float|null, text_sim: float, has_desc: bool, matches: bool}
     */
    protected function hitungMetrikTeks(LaporanKerusakan $laporan, LaporanKerusakan $kandidat, float $textThreshold): array
    {
        $judulSim = $this->hitungKemiripanTeks($laporan->judul, $kandidat->judul);
        $hasDesc = trim((string) ($laporan->deskripsi_kondisi ?? '')) !== ''
            && trim((string) ($kandidat->deskripsi_kondisi ?? '')) !== '';
        $descSim = $hasDesc ? $this->hitungKemiripanTeks($laporan->deskripsi_kondisi, $kandidat->deskripsi_kondisi) : null;

        $textSim = $descSim !== null
            ? round((max($judulSim, $descSim) * 0.5) + ((($judulSim + $descSim) / 2) * 0.5), 2)
            : $judulSim;

        $matches = $judulSim >= $textThreshold
            || ($descSim !== null && $descSim >= $textThreshold)
            || $textSim >= $textThreshold;

        return [
            'judul_sim' => $judulSim,
            'desc_sim' => $descSim,
            'text_sim' => $textSim,
            'has_desc' => $hasDesc,
            'matches' => $matches,
        ];
    }

    protected function hitungSkorKomposit(
        bool $kategoriSama,
        bool $kelurahanSama,
        array $location,
        float $textSim,
        float $radiusMeter
    ): float {
        $score = $kategoriSama ? 25.0 : 0.0;

        if ($location['lokasi_dekat']) {
            $ratio = $radiusMeter > 0 ? ($location['jarak_meter'] / $radiusMeter) : 0.0;
            $score += max(20.0, 40.0 * (1.0 - ($ratio * 0.5)));
        } elseif ($kelurahanSama) {
            $score += $location['coords_valid'] ? 18.0 : 25.0;
        }

        $score += 0.35 * $textSim;

        return round(min(100.0, $score), 2);
    }

    protected function susunAlasanIndikasi(
        LaporanKerusakan $kandidat,
        bool $kategoriSama,
        bool $kelurahanSama,
        array $location,
        array $text,
        float $textThreshold
    ): string {
        $reasons = [];
        if ($kategoriSama) {
            $katName = $kandidat->kategori->nama_kategori ?? 'Sama';
            $reasons[] = "Kategori sama ({$katName})";
        }
        if ($location['lokasi_dekat'] && $location['jarak_meter'] !== null) {
            $reasons[] = 'Lokasi berdekatan (~'.number_format($location['jarak_meter'], 0).' m)';
        }
        if ($kelurahanSama) {
            $kelName = $kandidat->kelurahan->nama_kelurahan ?? 'Sama';
            $reasons[] = "Wilayah sama (Kel. {$kelName})";
        }
        if ($text['judul_sim'] >= $textThreshold) {
            $reasons[] = 'Kemiripan judul ('.number_format($text['judul_sim'], 0).'%)';
        }
        if ($text['desc_sim'] !== null && $text['desc_sim'] >= $textThreshold) {
            $reasons[] = 'Kemiripan deskripsi ('.number_format($text['desc_sim'], 0).'%)';
        }
        if (! $location['coords_valid']) {
            $reasons[] = 'Koordinat tidak tersedia pada salah satu laporan';
        }
        if (! $text['has_desc']) {
            $reasons[] = 'Deskripsi kosong/tidak lengkap';
        }

        return implode('; ', $reasons);
    }

    /**
     * Memastikan koordinat tersedia dan valid secara numerik (tidak 0/null).
     */
    protected function hasValidCoordinates(LaporanKerusakan $laporan): bool
    {
        if ($laporan->latitude === null || $laporan->longitude === null) {
            return false;
        }

        $lat = (float) $laporan->latitude;
        $lng = (float) $laporan->longitude;

        return is_finite($lat) && is_finite($lng) && ($lat !== 0.0 || $lng !== 0.0);
    }

    /**
     * Menghitung jarak Haversine antar dua koordinat dalam satuan meter.
     */
    public function hitungJarakMeter(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0; // meter

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Menghitung persentase kemiripan teks (0 - 100) dari kombinasi Token Jaccard dan similar_text.
     */
    public function hitungKemiripanTeks(?string $textA, ?string $textB): float
    {
        $normA = $this->normalisasiTeks($textA);
        $normB = $this->normalisasiTeks($textB);

        if ($normA === '' || $normB === '') {
            return 0.0;
        }

        if ($normA === $normB) {
            return 100.0;
        }

        $tokensA = array_values(array_unique(array_filter(explode(' ', $normA), fn ($w) => mb_strlen($w) >= 2)));
        $tokensB = array_values(array_unique(array_filter(explode(' ', $normB), fn ($w) => mb_strlen($w) >= 2)));

        $jaccard = 0.0;
        if (! empty($tokensA) && ! empty($tokensB)) {
            $intersection = count(array_intersect($tokensA, $tokensB));
            $union = count(array_unique(array_merge($tokensA, $tokensB)));
            $jaccard = $union > 0 ? ($intersection / $union) * 100.0 : 0.0;
        }

        $charPercent = 0.0;
        similar_text($normA, $normB, $charPercent);

        return round(($jaccard * 0.55) + ($charPercent * 0.45), 2);
    }

    protected function normalisasiTeks(?string $text): string
    {
        $lower = mb_strtolower(trim((string) $text));
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? '';

        return trim(preg_replace('/\s+/', ' ', $cleaned) ?? '');
    }
}

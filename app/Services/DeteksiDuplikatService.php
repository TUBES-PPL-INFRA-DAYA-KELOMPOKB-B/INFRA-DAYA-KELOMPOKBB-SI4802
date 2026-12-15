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

        $results = collect();

        foreach ($pool as $kandidat) {
            $eval = $this->evaluasiPasangan(
                $laporan,
                $kandidat,
                $requireSameCategory,
                $radiusMeter,
                $maxKelurahanDistance,
                $textThreshold,
                $minCompositeScore
            );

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
        bool $requireSameCategory,
        float $radiusMeter,
        float $maxKelurahanDistance,
        float $textThreshold,
        float $minCompositeScore
    ): ?array {
        $kategoriSama = $laporan->kategori_id && (int) $laporan->kategori_id === (int) $kandidat->kategori_id;
        if ($requireSameCategory && ! $kategoriSama) {
            return null;
        }

        $kelurahanSama = $laporan->kelurahan_id && (int) $laporan->kelurahan_id === (int) $kandidat->kelurahan_id;
        $coordsValid = $this->hasValidCoordinates($laporan) && $this->hasValidCoordinates($kandidat);
        $jarakMeter = $coordsValid ? $this->computePairDistance($laporan, $kandidat) : null;
        $lokasiDekat = $jarakMeter !== null && $jarakMeter <= $radiusMeter;

        $textEval = $this->computeTextSimilarity($laporan, $kandidat, $textThreshold);
        $regionAndTextMatch = $kelurahanSama
            && $textEval['matches']
            && (! $coordsValid || $jarakMeter <= $maxKelurahanDistance);

        if (! $lokasiDekat && ! $regionAndTextMatch) {
            return null;
        }

        $finalScore = $this->computeCompositeScore(
            $kategoriSama,
            $lokasiDekat,
            $jarakMeter,
            $radiusMeter,
            $kelurahanSama,
            $coordsValid,
            $textEval['composite']
        );

        if ($finalScore < $minCompositeScore) {
            return null;
        }

        return [
            'kandidat' => $kandidat,
            'nilai_kemiripan' => $finalScore,
            'jarak_meter' => $jarakMeter,
            'alasan_indikasi' => $this->buildIndikasiReasons(
                $kategoriSama,
                $kandidat,
                $lokasiDekat,
                $jarakMeter,
                $kelurahanSama,
                $textEval,
                $textThreshold,
                $coordsValid
            ),
        ];
    }

    /**
     * Hitung jarak meter (rounded 2 desimal) antara dua laporan berkoordinat valid.
     */
    private function computePairDistance(LaporanKerusakan $laporan, LaporanKerusakan $kandidat): float
    {
        return round($this->hitungJarakMeter(
            (float) $laporan->latitude,
            (float) $laporan->longitude,
            (float) $kandidat->latitude,
            (float) $kandidat->longitude
        ), 2);
    }

    /**
     * Hitung kemiripan judul dan deskripsi antara dua laporan.
     *
     * @return array{judul: float, desc: float|null, has_desc: bool, composite: float, matches: bool}
     */
    private function computeTextSimilarity(
        LaporanKerusakan $laporan,
        LaporanKerusakan $kandidat,
        float $textThreshold
    ): array {
        $judulSim = $this->hitungKemiripanTeks($laporan->judul, $kandidat->judul);
        $hasDesc = trim((string) ($laporan->deskripsi_kondisi ?? '')) !== ''
            && trim((string) ($kandidat->deskripsi_kondisi ?? '')) !== '';
        $descSim = $hasDesc ? $this->hitungKemiripanTeks($laporan->deskripsi_kondisi, $kandidat->deskripsi_kondisi) : null;

        if ($descSim !== null) {
            $avgSim = ($judulSim + $descSim) / 2;
            $textSim = round((max($judulSim, $descSim) * 0.5) + ($avgSim * 0.5), 2);
        } else {
            $textSim = $judulSim;
        }

        $matches = $judulSim >= $textThreshold
            || ($descSim !== null && $descSim >= $textThreshold)
            || $textSim >= $textThreshold;

        return [
            'judul' => $judulSim,
            'desc' => $descSim,
            'has_desc' => $hasDesc,
            'composite' => $textSim,
            'matches' => $matches,
        ];
    }

    /**
     * Hitung skor komposit kemiripan (0 - 100) berdasarkan kategori, lokasi, wilayah, dan teks.
     */
    private function computeCompositeScore(
        bool $kategoriSama,
        bool $lokasiDekat,
        ?float $jarakMeter,
        float $radiusMeter,
        bool $kelurahanSama,
        bool $coordsValid,
        float $textSim
    ): float {
        $score = $kategoriSama ? 25.0 : 0.0;

        if ($lokasiDekat) {
            $ratio = $radiusMeter > 0 ? ($jarakMeter / $radiusMeter) : 0.0;
            $score += max(20.0, 40.0 * (1.0 - ($ratio * 0.5)));
        } elseif ($kelurahanSama) {
            $score += $coordsValid ? 18.0 : 25.0;
        }

        $score += 0.35 * $textSim;

        return round(min(100.0, $score), 2);
    }

    /**
     * Susun ringkasan alasan indikasi duplikat yang mudah dipahami Admin.
     *
     * @param  array{judul: float, desc: float|null, has_desc: bool, composite: float, matches: bool}  $textEval
     */
    private function buildIndikasiReasons(
        bool $kategoriSama,
        LaporanKerusakan $kandidat,
        bool $lokasiDekat,
        ?float $jarakMeter,
        bool $kelurahanSama,
        array $textEval,
        float $textThreshold,
        bool $coordsValid
    ): string {
        $reasons = [];

        if ($kategoriSama) {
            $katName = $kandidat->kategori->nama_kategori ?? 'Sama';
            $reasons[] = "Kategori sama ({$katName})";
        }
        if ($lokasiDekat && $jarakMeter !== null) {
            $reasons[] = 'Lokasi berdekatan (~'.number_format($jarakMeter, 0).' m)';
        }
        if ($kelurahanSama) {
            $kelName = $kandidat->kelurahan->nama_kelurahan ?? 'Sama';
            $reasons[] = "Wilayah sama (Kel. {$kelName})";
        }
        if ($textEval['judul'] >= $textThreshold) {
            $reasons[] = 'Kemiripan judul ('.number_format($textEval['judul'], 0).'%)';
        }
        if ($textEval['desc'] !== null && $textEval['desc'] >= $textThreshold) {
            $reasons[] = 'Kemiripan deskripsi ('.number_format($textEval['desc'], 0).'%)';
        }
        if (! $coordsValid) {
            $reasons[] = 'Koordinat tidak tersedia pada salah satu laporan';
        }
        if (! $textEval['has_desc']) {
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

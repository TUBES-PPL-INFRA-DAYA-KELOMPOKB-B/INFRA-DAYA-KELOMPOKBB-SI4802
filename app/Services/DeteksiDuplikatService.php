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
        $aturan = [
            'kategori_wajib' => (bool) ($config['require_same_category'] ?? true),
            'radius' => (float) ($config['radius_meter'] ?? 150),
            'batas_wilayah' => (float) ($config['max_kelurahan_distance_meter'] ?? 1000),
            'ambang_teks' => (float) ($config['text_similarity_threshold'] ?? 40.0),
            'skor_minimum' => (float) ($config['min_composite_score'] ?? 35.0),
        ];
        $lookbackDays = $config['lookback_days'] ?? 60;
        $excludedStatuses = (array) ($config['excluded_statuses'] ?? ['ditolak']);
        $maxCandidates = (int) ($config['max_candidates'] ?? 10);

        $referenceTime = $laporan->created_at ?? now();

        $query = LaporanKerusakan::with(['kategori', 'kelurahan.kecamatan'])
            ->where('id', '!=', $laporan->id ?? 0)
            ->when(! empty($excludedStatuses), fn ($q) => $q->whereNotIn('status', $excludedStatuses))
            ->when($aturan['kategori_wajib'] && $laporan->kategori_id, fn ($q) => $q->where('kategori_id', $laporan->kategori_id))
            ->when($lookbackDays, fn ($q) => $q->where('created_at', '>=', $referenceTime->copy()->subDays((int) $lookbackDays)));

        $pool = $query->orderByDesc('created_at')->limit(200)->get();

        $results = collect();

        foreach ($pool as $kandidat) {
            $eval = $this->evaluasiPasangan($laporan, $kandidat, $aturan);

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
        array $aturan
    ): ?array {
        $kategoriSama = $this->idSama($laporan->kategori_id, $kandidat->kategori_id);
        if ($aturan['kategori_wajib'] && !$kategoriSama) {
            return null;
        }

        $lokasi = $this->bandingkanLokasi($laporan, $kandidat, $aturan);
        $teks = $this->bandingkanTeks($laporan, $kandidat, $aturan['ambang_teks']);
        if (!$lokasi['dekat'] && !($lokasi['wilayah_valid'] && $teks['cocok'])) {
            return null;
        }

        $skor = ($kategoriSama ? 25.0 : 0.0) + $lokasi['skor'] + 0.35 * $teks['gabungan'];
        $finalScore = round(min(100.0, $skor), 2);
        if ($finalScore < $aturan['skor_minimum']) {
            return null;
        }

        return [
            'kandidat' => $kandidat,
            'nilai_kemiripan' => $finalScore,
            'jarak_meter' => $lokasi['jarak'],
            'alasan_indikasi' => $this->alasanIndikasi($kandidat, $kategoriSama, $lokasi, $teks),
        ];
    }

    private function idSama(mixed $a, mixed $b): bool
    {
        return (bool) $a && (int) $a === (int) $b;
    }

    private function jarakAntarLaporan(LaporanKerusakan $a, LaporanKerusakan $b): ?float
    {
        if (!$this->hasValidCoordinates($a) || !$this->hasValidCoordinates($b)) {
            return null;
        }

        return round($this->hitungJarakMeter(
            (float) $a->latitude,
            (float) $a->longitude,
            (float) $b->latitude,
            (float) $b->longitude
        ), 2);
    }

    private function bandingkanLokasi(LaporanKerusakan $a, LaporanKerusakan $b, array $aturan): array
    {
        $sama = $this->idSama($a->kelurahan_id, $b->kelurahan_id);
        $jarak = $this->jarakAntarLaporan($a, $b);
        $radius = $aturan['radius'];
        $dekat = $jarak !== null && $jarak <= $radius;
        $skor = 0.0;
        if ($dekat) {
            $rasio = $radius > 0 ? $jarak / $radius : 0.0;
            $skor = max(20.0, 40.0 * (1.0 - ($rasio * 0.5)));
        } elseif ($sama) {
            $skor = $jarak === null ? 25.0 : 18.0;
        }

        return [
            'jarak' => $jarak,
            'dekat' => $dekat,
            'kelurahan_sama' => $sama,
            'wilayah_valid' => $sama && ($jarak === null || $jarak <= $aturan['batas_wilayah']),
            'skor' => $skor,
        ];
    }

    private function bandingkanTeks(LaporanKerusakan $a, LaporanKerusakan $b, float $ambang): array
    {
        $judul = $this->hitungKemiripanTeks($a->judul, $b->judul);
        $deskripsi = null;
        $gabungan = $judul;
        if (trim((string) $a->deskripsi_kondisi) !== '' && trim((string) $b->deskripsi_kondisi) !== '') {
            $deskripsi = $this->hitungKemiripanTeks($a->deskripsi_kondisi, $b->deskripsi_kondisi);
            $rata = ($judul + $deskripsi) / 2;
            $gabungan = round(max($judul, $deskripsi) * 0.5 + $rata * 0.5, 2);
        }

        return [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'gabungan' => $gabungan,
            'ambang' => $ambang,
            'cocok' => max($judul, $deskripsi ?? $judul, $gabungan) >= $ambang,
        ];
    }

    private function alasanIndikasi(LaporanKerusakan $kandidat, bool $kategoriSama, array $lokasi, array $teks): string
    {
        $jarakMeter = $lokasi['jarak'];
        $judulSim = $teks['judul'];
        $descSim = $teks['deskripsi'];
        $textThreshold = $teks['ambang'];
        $reasons = [];
        if ($kategoriSama) {
            $katName = $kandidat->kategori->nama_kategori ?? 'Sama';
            $reasons[] = "Kategori sama ({$katName})";
        }
        if ($lokasi['dekat']) {
            $reasons[] = 'Lokasi berdekatan (~'.number_format($jarakMeter, 0).' m)';
        }
        if ($lokasi['kelurahan_sama']) {
            $kelName = $kandidat->kelurahan->nama_kelurahan ?? 'Sama';
            $reasons[] = "Wilayah sama (Kel. {$kelName})";
        }
        if ($judulSim >= $textThreshold) {
            $reasons[] = 'Kemiripan judul ('.number_format($judulSim, 0).'%)';
        }
        if ($descSim !== null && $descSim >= $textThreshold) {
            $reasons[] = 'Kemiripan deskripsi ('.number_format($descSim, 0).'%)';
        }
        if ($jarakMeter === null) {
            $reasons[] = 'Koordinat tidak tersedia pada salah satu laporan';
        }
        if ($descSim === null) {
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

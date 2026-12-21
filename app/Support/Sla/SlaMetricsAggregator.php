<?php

namespace App\Support\Sla;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menghitung dan menyusun ringkasan serta dataset grafik capaian SLA.
 */
class SlaMetricsAggregator
{
    private const LABEL_NO_DATA = 'Tidak ada data';

    private int $totalTerukur = 0;

    private int $memenuhiRespon = 0;

    private int $melewatiRespon = 0;

    private int $memenuhiSelesai = 0;

    private int $melewatiSelesai = 0;

    private float $totalDurasiResponJam = 0.0;

    private int $countDurasiRespon = 0;

    private float $totalDurasiSelesaiJam = 0.0;

    private int $countDurasiSelesai = 0;

    /**
     * @param  Collection<int, object>  $kategoriRows
     * @param  Collection<int, object>  $laporanRows
     * @param  array<string, mixed>  $periodeInfo
     * @return array<string, mixed>
     */
    // Berfungsi untuk mengolah data kategori dan laporan menjadi ringkasan persentase SLA, dataset grafik, dan detail per kategori (PBI-31)
    public function buildReport(Collection $kategoriRows, Collection $laporanRows, array $periodeInfo): array
    {
        $this->resetCounters();
        $buckets = $this->initBuckets($kategoriRows);

        foreach ($laporanRows as $row) {
            $this->processLaporanRow($row, $buckets);
        }

        return [
            'periode' => $periodeInfo,
            'ringkasan' => $this->buildRingkasan(),
            'charts' => $this->buildCharts($buckets),
            'kategori_detail' => $this->buildKategoriDetail($buckets),
        ];
    }

    // Berfungsi untuk mereset seluruh penghitung agregasi sebelum menghitung laporan baru (PBI-31)
    protected function resetCounters(): void
    {
        $this->totalTerukur = 0;
        $this->memenuhiRespon = 0;
        $this->melewatiRespon = 0;
        $this->memenuhiSelesai = 0;
        $this->melewatiSelesai = 0;
        $this->totalDurasiResponJam = 0.0;
        $this->countDurasiRespon = 0;
        $this->totalDurasiSelesaiJam = 0.0;
        $this->countDurasiSelesai = 0;
    }

    /**
     * @param  Collection<int, object>  $kategoriRows
     * @return array<int, KategoriSlaBucket>
     */
    // Berfungsi untuk menyiapkan bucket akumulator metrik SLA untuk setiap kategori infrastruktur (PBI-31)
    protected function initBuckets(Collection $kategoriRows): array
    {
        $buckets = [];
        foreach ($kategoriRows as $row) {
            $buckets[(int) $row->id] = new KategoriSlaBucket($row);
        }

        return $buckets;
    }

    /**
     * @param  array<int, KategoriSlaBucket>  $buckets
     */
    // Berfungsi untuk mengevaluasi satu baris laporan pada tahap respon & penyelesaian lalu mencatatnya ke bucket kategori (PBI-31)
    protected function processLaporanRow(object $row, array $buckets): void
    {
        $this->totalTerukur++;
        $createdAt = Carbon::parse($row->created_at);

        $responMet = $this->evaluateRespon($createdAt, $row);
        $selesaiMet = $this->evaluateSelesai($createdAt, $row);

        $kategoriId = (int) $row->kategori_id;
        if (isset($buckets[$kategoriId])) {
            $buckets[$kategoriId]->record($responMet, $selesaiMet);
        }
    }

    // Berfungsi untuk menghitung apakah waktu respon (created_at ke tanggal_disposisi) memenuhi target SLA respon (PBI-31)
    protected function evaluateRespon(Carbon $createdAt, object $row): bool
    {
        $eval = $this->evaluateStage($createdAt, $row->tanggal_disposisi, (int) $row->target_respon_jam);
        if ($eval['jam'] !== null) {
            $this->totalDurasiResponJam += $eval['jam'];
            $this->countDurasiRespon++;
        }

        if ($eval['met']) {
            $this->memenuhiRespon++;
        } else {
            $this->melewatiRespon++;
        }

        return $eval['met'];
    }

    // Berfungsi untuk menghitung apakah waktu penyelesaian (created_at ke tanggal_selesai) memenuhi target SLA selesai (PBI-31)
    protected function evaluateSelesai(Carbon $createdAt, object $row): bool
    {
        $rawSelesai = $row->status === 'selesai'
            ? ($row->hasil_tanggal_selesai ?? $row->laporan_selesai_at ?? $row->disposisi_tanggal_selesai)
            : null;

        $eval = $this->evaluateStage($createdAt, $rawSelesai, (int) $row->target_selesai_jam);
        if ($eval['jam'] !== null) {
            $this->totalDurasiSelesaiJam += $eval['jam'];
            $this->countDurasiSelesai++;
        }

        if ($eval['met']) {
            $this->memenuhiSelesai++;
        } else {
            $this->melewatiSelesai++;
        }

        return $eval['met'];
    }

    /**
     * @return array{met: bool, jam: ?float}
     */
    // Berfungsi untuk mengevaluasi apakah satu tahap (respon atau selesai) masih memenuhi batas waktu target SLA (PBI-31)
    protected function evaluateStage(Carbon $createdAt, ?string $completedRaw, int $targetJam): array
    {
        if ($completedRaw === null) {
            return ['met' => false, 'jam' => null];
        }

        $completedAt = Carbon::parse($completedRaw);
        $detik = max(0, $createdAt->diffInSeconds($completedAt, false));
        $targetDetik = $targetJam * 3600;

        return [
            'met' => $detik <= $targetDetik,
            'jam' => $detik / 3600,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    // Berfungsi untuk menyusun data kartu ringkasan (persentase capaian, jumlah memenuhi/melewati, dan rata-rata jam) (PBI-31)
    protected function buildRingkasan(): array
    {
        $hasData = $this->totalTerukur > 0;
        $selesaiPersen = $hasData ? $this->percent($this->memenuhiSelesai, $this->totalTerukur) : null;
        $responPersen = $hasData ? $this->percent($this->memenuhiRespon, $this->totalTerukur) : null;

        return [
            'has_data' => $hasData,
            'total_terukur' => $this->totalTerukur,
            'memenuhi_sla' => $this->memenuhiSelesai,
            'melewati_sla' => $this->melewatiSelesai,
            'capaian_persen' => $selesaiPersen,
            'capaian_label' => $selesaiPersen !== null ? $this->formatPersen($selesaiPersen) : self::LABEL_NO_DATA,
            'memenuhi_respon' => $this->memenuhiRespon,
            'melewati_respon' => $this->melewatiRespon,
            'capaian_respon_persen' => $responPersen,
            'capaian_respon_label' => $responPersen !== null ? $this->formatPersen($responPersen) : self::LABEL_NO_DATA,
            'rata_rata_respon_jam' => $this->average($this->totalDurasiResponJam, $this->countDurasiRespon),
            'rata_rata_selesai_jam' => $this->average($this->totalDurasiSelesaiJam, $this->countDurasiSelesai),
        ];
    }

    /**
     * @param  array<int, KategoriSlaBucket>  $buckets
     * @return array<string, mixed>
     */
    // Berfungsi untuk menyusun dataset grafik batang per kategori dan grafik donat penyelesaian SLA (PBI-31)
    protected function buildCharts(array $buckets): array
    {
        $hasData = $this->totalTerukur > 0;
        $barData = $this->buildBarDataset($buckets);

        return [
            'has_data' => $hasData,
            'bar_per_kategori' => $barData,
            'donat_penyelesaian' => [
                'labels' => ['Memenuhi SLA', 'Melewati SLA'],
                'data' => [$this->memenuhiSelesai, $this->melewatiSelesai],
                'persen' => [
                    $hasData ? $this->percent($this->memenuhiSelesai, $this->totalTerukur) : 0.0,
                    $hasData ? $this->percent($this->melewatiSelesai, $this->totalTerukur) : 0.0,
                ],
            ],
        ];
    }

    /**
     * @param  array<int, KategoriSlaBucket>  $buckets
     * @return array<string, mixed>
     */
    // Berfungsi untuk menyusun label, persentase, dan metadata tooltip grafik batang per kategori (PBI-31)
    protected function buildBarDataset(array $buckets): array
    {
        $labels = [];
        $responPersen = [];
        $selesaiPersen = [];
        $responMeta = [];
        $selesaiMeta = [];

        foreach ($buckets as $bucket) {
            $entry = $bucket->toBarEntry();
            $labels[] = $entry['label'];
            $responPersen[] = $entry['respon_persen'];
            $selesaiPersen[] = $entry['selesai_persen'];
            $responMeta[] = $entry['respon_meta'];
            $selesaiMeta[] = $entry['selesai_meta'];
        }

        return [
            'labels' => $labels,
            'respon_persen' => $responPersen,
            'selesai_persen' => $selesaiPersen,
            'respon_meta' => $responMeta,
            'selesai_meta' => $selesaiMeta,
        ];
    }

    /**
     * @param  array<int, KategoriSlaBucket>  $buckets
     * @return array<int, array<string, mixed>>
     */
    // Berfungsi untuk menyusun daftar rincian capaian SLA per kategori dalam bentuk array tabel (PBI-31)
    protected function buildKategoriDetail(array $buckets): array
    {
        $details = [];
        foreach ($buckets as $bucket) {
            $hasData = $bucket->totalTerukur > 0;
            $responLabel = $hasData ? $this->formatPersen($bucket->responPersen()) : self::LABEL_NO_DATA;
            $selesaiLabel = $hasData ? $this->formatPersen($bucket->selesaiPersen()) : self::LABEL_NO_DATA;
            $details[] = $bucket->toDetailArray($responLabel, $selesaiLabel);
        }

        return $details;
    }

    // Berfungsi untuk menghitung persentase pembulatan 1 angka di belakang koma (PBI-31)
    protected function percent(int $numerator, int $denominator): float
    {
        return round(($numerator / $denominator) * 100, 1);
    }

    // Berfungsi untuk menghitung rata-rata durasi jam dengan aman saat pembagi nol (PBI-31)
    protected function average(float $sum, int $count): float
    {
        return $count > 0 ? round($sum / $count, 1) : 0.0;
    }

    // Berfungsi untuk memformat angka persentase menjadi teks bersih seperti "80%" atau "83.3%" (PBI-31)
    protected function formatPersen(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');

        return $formatted.'%';
    }
}


<?php

namespace App\Services;

use App\Support\Sla\SlaMetricsAggregator;
use App\Support\Sla\SlaQueryRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class SlaCapaianService
{
    private const DEFAULT_PERIODE = '30_hari';

    private const DISPLAY_DATE_FORMAT = 'd M Y';

    protected SlaQueryRepository $repository;

    protected SlaMetricsAggregator $aggregator;

    public function __construct(
        SlaQueryRepository $repository,
        SlaMetricsAggregator $aggregator
    ) {
        $this->repository = $repository;
        $this->aggregator = $aggregator;
    }

    /**
     * Selesaikan parameter filter periode berdasarkan laporan_kerusakan.created_at (KF-31.4).
     * Pilihan: 7_hari, 30_hari (default), bulan_ini, kustom.
     *
     * @return array{
     *     periode: string,
     *     tanggal_mulai: string,
     *     tanggal_akhir: string,
     *     start: Carbon,
     *     end: Carbon,
     *     label: string
     * }
     */
    public function resolvePeriode(
        ?string $periode = null,
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null
    ): array {
        $periodeKey = $periode ?: self::DEFAULT_PERIODE;

        if ($periodeKey === '7_hari') {
            return $this->buildRollingPeriod('7_hari', 6, '7 Hari Terakhir');
        }

        if ($periodeKey === 'bulan_ini') {
            $start = now()->startOfMonth()->startOfDay();
            $end = now()->endOfMonth()->endOfDay();

            return $this->formatPeriodeResult('bulan_ini', $start, $end, 'Bulan Ini ('.$start->translatedFormat('F Y').')');
        }

        if ($periodeKey === 'kustom' && ! empty($tanggalMulai) && ! empty($tanggalAkhir)) {
            return $this->buildCustomPeriod($tanggalMulai, $tanggalAkhir);
        }

        return $this->buildRollingPeriod(self::DEFAULT_PERIODE, 29, '30 Hari Terakhir');
    }

    /**
     * Hitung seluruh metrik capaian SLA (PBI-31) sesuai PRD Bagian 6 & 7.2.
     *
     * @return array<string, mixed>
     */
    public function getCapaianSlaData(Carbon $start, Carbon $end, ?array $periodeMeta = null): array
    {
        $kategoriRows = $this->repository->fetchKategoriTargets();
        $laporanRows = $this->repository->fetchMeasuredLaporanRows($start, $end);
        $periodeInfo = [
            'key' => $periodeMeta['periode'] ?? self::DEFAULT_PERIODE,
            'tanggal_mulai' => $start->toDateString(),
            'tanggal_akhir' => $end->toDateString(),
            'label' => $periodeMeta['label'] ?? ($start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT)),
        ];

        return $this->aggregator->buildReport($kategoriRows, $laporanRows, $periodeInfo);
    }

    /**
     * PBI-32: Ambil daftar laporan terlambat (status Diproses yang melewati target_selesai_jam)
     * secara terpaginasi (10 per halaman) dengan pengurutan dinamis (KF-32.1 s/d KF-32.8).
     */
    public function getTugasTerlambat(
        string $sortBy = 'keterlambatan',
        string $sortDir = 'desc',
        int $perPage = 10
    ): LengthAwarePaginator {
        $paginator = $this->repository->paginateLateTasks($sortBy, $sortDir, $perPage);
        $collection = $paginator->getCollection();
        $mapped = $collection->map(fn (object $row): object => $this->enrichLateTaskRow($row));
        $paginator->setCollection($mapped);

        return $paginator;
    }

    /**
     * Format durasi keterlambatan dalam hari dan jam (KF-32.2).
     */
    public function formatKeterlambatan(int $detik): string
    {
        $totalJam = intdiv(max(0, $detik), 3600);
        $hari = intdiv($totalJam, 24);
        $jam = $totalJam % 24;

        return "{$hari} hari {$jam} jam";
    }

    /**
     * @return array{periode: string, tanggal_mulai: string, tanggal_akhir: string, start: Carbon, end: Carbon, label: string}
     */
    protected function buildRollingPeriod(string $key, int $daysBack, string $prefix): array
    {
        $start = now()->subDays($daysBack)->startOfDay();
        $end = now()->endOfDay();
        $label = $prefix.' ('.$start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT).')';

        return $this->formatPeriodeResult($key, $start, $end, $label);
    }

    /**
     * @return array{periode: string, tanggal_mulai: string, tanggal_akhir: string, start: Carbon, end: Carbon, label: string}
     */
    protected function buildCustomPeriod(string $tanggalMulai, string $tanggalAkhir): array
    {
        $start = Carbon::parse($tanggalMulai)->startOfDay();
        $end = Carbon::parse($tanggalAkhir)->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [(clone $end)->startOfDay(), (clone $start)->endOfDay()];
        }

        $label = $start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT);

        return $this->formatPeriodeResult('kustom', $start, $end, $label);
    }

    /**
     * @return array{periode: string, tanggal_mulai: string, tanggal_akhir: string, start: Carbon, end: Carbon, label: string}
     */
    protected function formatPeriodeResult(string $key, Carbon $start, Carbon $end, string $label): array
    {
        return [
            'periode' => $key,
            'tanggal_mulai' => $start->toDateString(),
            'tanggal_akhir' => $end->toDateString(),
            'start' => $start,
            'end' => $end,
            'label' => $label,
        ];
    }

    protected function enrichLateTaskRow(object $row): object
    {
        $detik = max(0, (int) round((float) $row->keterlambatan_detik));
        $row->keterlambatan_detik = $detik;
        $row->lama_keterlambatan = $this->formatKeterlambatan($detik);
        $row->created_at_carbon = Carbon::parse($row->created_at);
        $row->target_selesai_carbon = Carbon::parse($row->target_selesai_at);

        return $row;
    }
}
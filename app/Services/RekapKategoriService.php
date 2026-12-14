<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\LaporanKerusakan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RekapKategoriService
{
    public const MISSING_CATEGORY_MARKER = 'tidak-tersedia';

    public const MISSING_CATEGORY_LABEL = 'Kategori tidak tersedia';

    /** @var list<string> */
    private const DETAIL_COLUMNS = [
        'laporan_kerusakan.id',
        'laporan_kerusakan.nomor_tiket',
        'laporan_kerusakan.kategori_id',
        'laporan_kerusakan.kelurahan_id',
        'laporan_kerusakan.judul',
        'laporan_kerusakan.status',
        'laporan_kerusakan.created_at',
    ];

    public function __construct(
        protected RekapService $rekapService
    ) {}

    public function formatPercentage(?float $percentage): string
    {
        if ($percentage === null) {
            return '—';
        }

        $formatted = rtrim(rtrim(number_format($percentage, 2, ',', '.'), '0'), ',');

        return "{$formatted}%";
    }

    public function calculatePercentage(int $numerator, int $denominator): ?float
    {
        return $denominator <= 0 ? null : round(($numerator / $denominator) * 100, 2);
    }

    /**
     * Mengambil rekapitulasi laporan per kategori dalam satu pemuatan yang konsisten untuk tabel dan grafik.
     *
     * @return array<string, mixed>
     */
    public function getCategorySummaryData(
        string $tanggalMulai,
        string $tanggalAkhir,
        ?string $storageTimezone = null
    ): array {
        $masterCategories = KategoriInfrastruktur::query()
            ->select(['id', 'nama_kategori'])
            ->orderBy('id')
            ->get();

        $bounds = $this->rekapService->buildPeriodBoundaries($tanggalMulai, $tanggalAkhir, $storageTimezone);
        $groupedRows = $this->buildPeriodBaseQuery($bounds['start_sql'], $bounds['end_exclusive_sql'])
            ->selectRaw('laporan_kerusakan.kategori_id, laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.kategori_id', 'laporan_kerusakan.status')
            ->get();

        [$buckets, $missingBucket, $overall] = $this->aggregateGroupedBuckets($groupedRows, $masterCategories);

        $totalKeseluruhan = $overall['total_laporan'];
        $overallPct = $this->calculatePercentage($overall['selesai'], $totalKeseluruhan);
        $overall['persentase_penyelesaian'] = $overallPct;
        $overall['persentase_penyelesaian_label'] = $this->formatPercentage($overallPct);

        $rows = $this->buildSortedCategoryRows($masterCategories, $buckets, $missingBucket, $totalKeseluruhan);
        $hasMasterCategories = $masterCategories->isNotEmpty();

        return [
            'rows' => $rows,
            'chart' => $this->buildChartData($rows),
            'overall' => $overall,
            'has_master_categories' => $hasMasterCategories,
            'no_master_and_no_reports' => ! $hasMasterCategories && $totalKeseluruhan === 0,
            'period_has_no_reports' => $totalKeseluruhan === 0,
            'updated_at_wib' => CarbonImmutable::now(RekapService::WIB_TIMEZONE),
        ];
    }

    /**
     * Memvalidasi parameter kategori rincian (ID master valid atau penanda khusus tidak-tersedia) (AC39-24).
     *
     * @return array<string, mixed>
     */
    public function resolveCategoryParameter(string $kategoriParam): array
    {
        if ($kategoriParam === self::MISSING_CATEGORY_MARKER) {
            return [
                'valid' => true,
                'is_missing_group' => true,
                'kategori_id' => null,
                'nama_kategori' => self::MISSING_CATEGORY_LABEL,
                'route_param' => self::MISSING_CATEGORY_MARKER,
            ];
        }

        if (! ctype_digit($kategoriParam) || (int) $kategoriParam <= 0) {
            return ['valid' => false];
        }

        $kategori = KategoriInfrastruktur::query()->select(['id', 'nama_kategori'])->find((int) $kategoriParam);
        if ($kategori === null) {
            return ['valid' => false];
        }

        return [
            'valid' => true,
            'is_missing_group' => false,
            'kategori_id' => $kategori->id,
            'nama_kategori' => (string) $kategori->nama_kategori,
            'route_param' => (string) $kategori->id,
        ];
    }

    /**
     * Mengambil rincian laporan untuk kategori terpilih dalam periode WIB aktif (20 baris per halaman).
     *
     * @param  array{is_missing_group: bool, kategori_id: ?int, nama_kategori: string, route_param: string}  $resolvedCategory
     * @return array<string, mixed>
     */
    public function getCategoryDetailData(
        array $resolvedCategory,
        string $tanggalMulai,
        string $tanggalAkhir,
        int $page = 1,
        int $perPage = RekapService::PER_PAGE,
        ?string $storageTimezone = null
    ): array {
        $bounds = $this->rekapService->buildPeriodBoundaries($tanggalMulai, $tanggalAkhir, $storageTimezone);
        $startSql = $bounds['start_sql'];
        $endSql = $bounds['end_exclusive_sql'];

        $totalPeriode = $this->buildPeriodBaseQuery($startSql, $endSql)->count();
        $baseQuery = $this->buildCategoryDetailBaseQuery($resolvedCategory, $startSql, $endSql);

        $statusCounts = (clone $baseQuery)
            ->selectRaw('laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.status')
            ->pluck('aggregate', 'status');

        $stats = $this->buildDetailStats($statusCounts, $totalPeriode);
        $lastPage = max(1, (int) ceil($stats['total_laporan'] / $perPage));

        if ($page > $lastPage) {
            return [
                'redirect_to_page' => $lastPage,
                'stats' => $stats,
                'laporanList' => null,
                'updated_at_wib' => CarbonImmutable::now(RekapService::WIB_TIMEZONE),
            ];
        }

        $laporanList = $this->paginateCategoryDetail($baseQuery, $page, $perPage);

        return [
            'redirect_to_page' => null,
            'stats' => $stats,
            'laporanList' => $laporanList,
            'updated_at_wib' => CarbonImmutable::now(RekapService::WIB_TIMEZONE),
        ];
    }

    /**
     * @param  array{is_missing_group: bool, kategori_id: ?int}  $resolvedCategory
     */
    protected function buildCategoryDetailBaseQuery(
        array $resolvedCategory,
        string $startSql,
        string $endExclusiveSql
    ): Builder {
        $query = $this->buildPeriodBaseQuery($startSql, $endExclusiveSql);
        $isMissingGroup = $resolvedCategory['is_missing_group'];
        $kategoriId = $resolvedCategory['kategori_id'];

        if (! $isMissingGroup) {
            return $query->where('laporan_kerusakan.kategori_id', $kategoriId);
        }

        $masterIds = KategoriInfrastruktur::query()->pluck('id');

        return $query->where(function (Builder $q) use ($masterIds): void {
            $q->whereNull('laporan_kerusakan.kategori_id');
            if ($masterIds->isNotEmpty()) {
                $q->orWhereNotIn('laporan_kerusakan.kategori_id', $masterIds);
            }
        });
    }

    protected function buildPeriodBaseQuery(string $startSql, string $endExclusiveSql): Builder
    {
        return LaporanKerusakan::query()
            ->where('laporan_kerusakan.created_at', '>=', $startSql)
            ->where('laporan_kerusakan.created_at', '<', $endExclusiveSql)
            ->whereIn('laporan_kerusakan.status', RekapService::VALID_STATUSES);
    }

    /**
     * @return array{total_laporan: int, menunggu_verifikasi: int, diproses: int, selesai: int, ditolak: int}
     */
    protected function emptyBucket(): array
    {
        return [
            'total_laporan' => 0,
            'menunggu_verifikasi' => 0,
            'diproses' => 0,
            'selesai' => 0,
            'ditolak' => 0,
        ];
    }

    /**
     * @param  Collection<int, object>  $groupedRows
     * @param  Collection<int, KategoriInfrastruktur>  $masterCategories
     * @return array{0: array<int, array<string, int>>, 1: array<string, int>, 2: array<string, int>}
     */
    private function aggregateGroupedBuckets(Collection $groupedRows, Collection $masterCategories): array
    {
        $masterById = $masterCategories->keyBy('id');
        $buckets = [];
        foreach ($masterCategories as $cat) {
            $buckets[$cat->id] = $this->emptyBucket();
        }
        $missingBucket = $this->emptyBucket();

        foreach ($groupedRows as $row) {
            $katId = $row->kategori_id !== null ? (int) $row->kategori_id : null;
            $status = (string) $row->status;
            $count = (int) $row->aggregate;

            if ($katId !== null && $masterById->has($katId)) {
                $buckets[$katId][$status] += $count;
                $buckets[$katId]['total_laporan'] += $count;
            } else {
                $missingBucket[$status] += $count;
                $missingBucket['total_laporan'] += $count;
            }
        }

        $overall = $this->emptyBucket();
        foreach ($buckets as $bucket) {
            $this->accumulateBucket($overall, $bucket);
        }
        $this->accumulateBucket($overall, $missingBucket);

        return [$buckets, $missingBucket, $overall];
    }

    /**
     * @param  array<string, int>  $target
     * @param  array<string, int>  $source
     */
    private function accumulateBucket(array &$target, array $source): void
    {
        foreach (RekapService::VALID_STATUSES as $status) {
            $target[$status] += $source[$status];
        }
        $target['total_laporan'] += $source['total_laporan'];
    }

    /**
     * @param  Collection<int, KategoriInfrastruktur>  $masterCategories
     * @param  array<int, array<string, int>>  $buckets
     * @param  array<string, int>  $missingBucket
     * @return array<int, array<string, mixed>>
     */
    private function buildSortedCategoryRows(
        Collection $masterCategories,
        array $buckets,
        array $missingBucket,
        int $totalKeseluruhan
    ): array {
        $rows = [];
        foreach ($masterCategories as $cat) {
            $rows[] = $this->buildCategoryRow(
                $buckets[$cat->id],
                $totalKeseluruhan,
                $cat->id,
                (string) $cat->nama_kategori,
                (string) $cat->id,
                false
            );
        }

        usort($rows, static function (array $a, array $b): int {
            $cmp = strcasecmp($a['nama_kategori'], $b['nama_kategori']);

            return $cmp !== 0 ? $cmp : ($a['kategori_id'] <=> $b['kategori_id']);
        });

        if ($missingBucket['total_laporan'] > 0) {
            $rows[] = $this->buildCategoryRow(
                $missingBucket,
                $totalKeseluruhan,
                null,
                self::MISSING_CATEGORY_LABEL,
                self::MISSING_CATEGORY_MARKER,
                true
            );
        }

        return $rows;
    }

    /**
     * @param  array<string, int>  $bucket
     * @return array<string, mixed>
     */
    private function buildCategoryRow(
        array $bucket,
        int $totalKeseluruhan,
        ?int $kategoriId,
        string $namaKategori,
        string $routeParam,
        bool $isMissingGroup
    ): array {
        $total = $bucket['total_laporan'];
        $selesai = $bucket['selesai'];
        $distPct = $this->calculatePercentage($total, $totalKeseluruhan);
        $compPct = $this->calculatePercentage($selesai, $total);

        return [
            'kategori_id' => $kategoriId,
            'nama_kategori' => $namaKategori,
            'route_param' => $routeParam,
            'is_missing_group' => $isMissingGroup,
            'total_laporan' => $total,
            'menunggu_verifikasi' => $bucket['menunggu_verifikasi'],
            'diproses' => $bucket['diproses'],
            'selesai' => $selesai,
            'ditolak' => $bucket['ditolak'],
            'persentase_distribusi' => $distPct,
            'persentase_distribusi_label' => $this->formatPercentage($distPct),
            'persentase_penyelesaian' => $compPct,
            'persentase_penyelesaian_label' => $this->formatPercentage($compPct),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function buildChartData(array $rows): array
    {
        return array_map(static fn (array $r): array => [
            'kategori_id' => $r['kategori_id'],
            'nama_kategori' => $r['nama_kategori'],
            'route_param' => $r['route_param'],
            'is_missing_group' => $r['is_missing_group'],
            'total_laporan' => $r['total_laporan'],
            'persentase_distribusi' => $r['persentase_distribusi'],
            'persentase_distribusi_label' => $r['persentase_distribusi_label'],
        ], $rows);
    }

    /**
     * @param  Collection<string, int|string>  $statusCounts
     * @return array<string, mixed>
     */
    private function buildDetailStats(Collection $statusCounts, int $totalPeriode): array
    {
        $menunggu = (int) ($statusCounts['menunggu_verifikasi'] ?? 0);
        $diproses = (int) ($statusCounts['diproses'] ?? 0);
        $selesai = (int) ($statusCounts['selesai'] ?? 0);
        $ditolak = (int) ($statusCounts['ditolak'] ?? 0);
        $totalKategori = $menunggu + $diproses + $selesai + $ditolak;

        $distPct = $this->calculatePercentage($totalKategori, $totalPeriode);
        $compPct = $this->calculatePercentage($selesai, $totalKategori);

        return [
            'total_laporan' => $totalKategori,
            'menunggu_verifikasi' => $menunggu,
            'diproses' => $diproses,
            'selesai' => $selesai,
            'ditolak' => $ditolak,
            'total_periode' => $totalPeriode,
            'persentase_distribusi' => $distPct,
            'persentase_distribusi_label' => $this->formatPercentage($distPct),
            'persentase_penyelesaian' => $compPct,
            'persentase_penyelesaian_label' => $this->formatPercentage($compPct),
        ];
    }

    private function paginateCategoryDetail(Builder $baseQuery, int $page, int $perPage): LengthAwarePaginator
    {
        return (clone $baseQuery)
            ->select(self::DETAIL_COLUMNS)
            ->with([
                'kelurahan:id,kecamatan_id,nama_kelurahan',
                'kelurahan.kecamatan:id,nama_kecamatan',
            ])
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc')
            ->paginate($perPage, ['laporan_kerusakan.*'], 'page', $page)
            ->withQueryString();
    }
}

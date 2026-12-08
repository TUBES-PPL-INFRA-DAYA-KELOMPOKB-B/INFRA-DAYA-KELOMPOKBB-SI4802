<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\LaporanKerusakan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class RekapKategoriService
{
    public const MISSING_CATEGORY_MARKER = 'tidak-tersedia';

    public const MISSING_CATEGORY_LABEL = 'Kategori tidak tersedia';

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
        if ($denominator <= 0) {
            return null;
        }

        return round(($numerator / $denominator) * 100, 2);
    }

    /**
     * Mengambil rekapitulasi laporan per kategori dalam satu pemuatan yang konsisten untuk tabel dan grafik.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     chart: array<int, array<string, mixed>>,
     *     overall: array<string, mixed>,
     *     has_master_categories: bool,
     *     no_master_and_no_reports: bool,
     *     period_has_no_reports: bool,
     *     updated_at_wib: CarbonImmutable
     * }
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

        $masterById = $masterCategories->keyBy('id');

        $bounds = $this->rekapService->buildPeriodBoundaries(
            $tanggalMulai,
            $tanggalAkhir,
            $storageTimezone
        );

        $groupedRows = LaporanKerusakan::query()
            ->where('laporan_kerusakan.created_at', '>=', $bounds['start_sql'])
            ->where('laporan_kerusakan.created_at', '<', $bounds['end_exclusive_sql'])
            ->whereIn('laporan_kerusakan.status', RekapService::VALID_STATUSES)
            ->selectRaw('laporan_kerusakan.kategori_id, laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.kategori_id', 'laporan_kerusakan.status')
            ->get();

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

        // Hitung total keseluruhan periode dari seluruh kelompok (termasuk kategori tidak tersedia)
        $overall = $this->emptyBucket();
        foreach ($buckets as $b) {
            foreach (RekapService::VALID_STATUSES as $st) {
                $overall[$st] += $b[$st];
            }
            $overall['total_laporan'] += $b['total_laporan'];
        }
        foreach (RekapService::VALID_STATUSES as $st) {
            $overall[$st] += $missingBucket[$st];
        }
        $overall['total_laporan'] += $missingBucket['total_laporan'];

        $totalKeseluruhan = $overall['total_laporan'];
        $overallPct = $this->calculatePercentage($overall['selesai'], $totalKeseluruhan);
        $overall['persentase_penyelesaian'] = $overallPct;
        $overall['persentase_penyelesaian_label'] = $this->formatPercentage($overallPct);

        $rows = [];
        foreach ($masterCategories as $cat) {
            $b = $buckets[$cat->id];
            $distPct = $this->calculatePercentage($b['total_laporan'], $totalKeseluruhan);
            $compPct = $this->calculatePercentage($b['selesai'], $b['total_laporan']);

            $rows[] = [
                'kategori_id' => $cat->id,
                'nama_kategori' => (string) $cat->nama_kategori,
                'route_param' => (string) $cat->id,
                'is_missing_group' => false,
                'total_laporan' => $b['total_laporan'],
                'menunggu_verifikasi' => $b['menunggu_verifikasi'],
                'diproses' => $b['diproses'],
                'selesai' => $b['selesai'],
                'ditolak' => $b['ditolak'],
                'persentase_distribusi' => $distPct,
                'persentase_distribusi_label' => $this->formatPercentage($distPct),
                'persentase_penyelesaian' => $compPct,
                'persentase_penyelesaian_label' => $this->formatPercentage($compPct),
            ];
        }

        // Urutkan alfabetis berdasarkan nama_kategori dengan ID sebagai penentu tambahan (AC39-16)
        usort($rows, static function (array $a, array $b): int {
            $cmp = strcasecmp($a['nama_kategori'], $b['nama_kategori']);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['kategori_id'] <=> $b['kategori_id'];
        });

        // Tambahkan kelompok "Kategori tidak tersedia" bila ada laporan dengan referensi kategori hilang (AC39-09, AC39-23)
        if ($missingBucket['total_laporan'] > 0) {
            $distPct = $this->calculatePercentage($missingBucket['total_laporan'], $totalKeseluruhan);
            $compPct = $this->calculatePercentage($missingBucket['selesai'], $missingBucket['total_laporan']);

            $rows[] = [
                'kategori_id' => null,
                'nama_kategori' => self::MISSING_CATEGORY_LABEL,
                'route_param' => self::MISSING_CATEGORY_MARKER,
                'is_missing_group' => true,
                'total_laporan' => $missingBucket['total_laporan'],
                'menunggu_verifikasi' => $missingBucket['menunggu_verifikasi'],
                'diproses' => $missingBucket['diproses'],
                'selesai' => $missingBucket['selesai'],
                'ditolak' => $missingBucket['ditolak'],
                'persentase_distribusi' => $distPct,
                'persentase_distribusi_label' => $this->formatPercentage($distPct),
                'persentase_penyelesaian' => $compPct,
                'persentase_penyelesaian_label' => $this->formatPercentage($compPct),
            ];
        }

        // Bentuk data grafik dari himpunan dan urutan tabel yang persis sama (AC39-14, AC39-15, AC39-16)
        $chart = array_map(static fn (array $r): array => [
            'kategori_id' => $r['kategori_id'],
            'nama_kategori' => $r['nama_kategori'],
            'route_param' => $r['route_param'],
            'is_missing_group' => $r['is_missing_group'],
            'total_laporan' => $r['total_laporan'],
            'persentase_distribusi' => $r['persentase_distribusi'],
            'persentase_distribusi_label' => $r['persentase_distribusi_label'],
        ], $rows);

        $hasMasterCategories = $masterCategories->isNotEmpty();

        return [
            'rows' => $rows,
            'chart' => $chart,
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
     * @return array{
     *     valid: bool,
     *     is_missing_group?: bool,
     *     kategori_id?: ?int,
     *     nama_kategori?: string,
     *     route_param?: string
     * }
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

        $kategori = KategoriInfrastruktur::query()
            ->select(['id', 'nama_kategori'])
            ->find((int) $kategoriParam);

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
     * Mengambil rincian laporan untuk kategori terpilih (atau kelompok kategori tidak tersedia)
     * dalam periode WIB aktif dengan 20 baris per halaman (AC39-17..AC39-19, AC39-24, AC39-28).
     *
     * @param  array{is_missing_group: bool, kategori_id: ?int, nama_kategori: string, route_param: string}  $resolvedCategory
     * @return array{
     *     redirect_to_page: ?int,
     *     stats: array<string, mixed>,
     *     laporanList: ?LengthAwarePaginator,
     *     updated_at_wib: CarbonImmutable
     * }
     */
    public function getCategoryDetailData(
        array $resolvedCategory,
        string $tanggalMulai,
        string $tanggalAkhir,
        int $page = 1,
        int $perPage = RekapService::PER_PAGE,
        ?string $storageTimezone = null
    ): array {
        $bounds = $this->rekapService->buildPeriodBoundaries(
            $tanggalMulai,
            $tanggalAkhir,
            $storageTimezone
        );

        // Hitung total keseluruhan periode untuk persentase distribusi kategori ini
        $totalPeriode = LaporanKerusakan::query()
            ->where('laporan_kerusakan.created_at', '>=', $bounds['start_sql'])
            ->where('laporan_kerusakan.created_at', '<', $bounds['end_exclusive_sql'])
            ->whereIn('laporan_kerusakan.status', RekapService::VALID_STATUSES)
            ->count();

        $baseQuery = $this->buildCategoryDetailBaseQuery(
            $resolvedCategory,
            $bounds['start_sql'],
            $bounds['end_exclusive_sql']
        );

        $statusCounts = (clone $baseQuery)
            ->selectRaw('laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.status')
            ->pluck('aggregate', 'status');

        $menunggu = (int) ($statusCounts['menunggu_verifikasi'] ?? 0);
        $diproses = (int) ($statusCounts['diproses'] ?? 0);
        $selesai = (int) ($statusCounts['selesai'] ?? 0);
        $ditolak = (int) ($statusCounts['ditolak'] ?? 0);
        $totalKategori = $menunggu + $diproses + $selesai + $ditolak;

        $distPct = $this->calculatePercentage($totalKategori, $totalPeriode);
        $compPct = $this->calculatePercentage($selesai, $totalKategori);

        $stats = [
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

        $lastPage = max(1, (int) ceil($totalKategori / $perPage));
        if ($page > $lastPage) {
            return [
                'redirect_to_page' => $lastPage,
                'stats' => $stats,
                'laporanList' => null,
                'updated_at_wib' => CarbonImmutable::now(RekapService::WIB_TIMEZONE),
            ];
        }

        $laporanList = (clone $baseQuery)
            ->select([
                'laporan_kerusakan.id',
                'laporan_kerusakan.nomor_tiket',
                'laporan_kerusakan.kategori_id',
                'laporan_kerusakan.kelurahan_id',
                'laporan_kerusakan.judul',
                'laporan_kerusakan.status',
                'laporan_kerusakan.created_at',
            ])
            ->with([
                'kelurahan:id,kecamatan_id,nama_kelurahan',
                'kelurahan.kecamatan:id,nama_kecamatan',
            ])
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc')
            ->paginate($perPage, ['laporan_kerusakan.*'], 'page', $page)
            ->withQueryString();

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
        $query = LaporanKerusakan::query()
            ->where('laporan_kerusakan.created_at', '>=', $startSql)
            ->where('laporan_kerusakan.created_at', '<', $endExclusiveSql)
            ->whereIn('laporan_kerusakan.status', RekapService::VALID_STATUSES);

        if ($resolvedCategory['is_missing_group']) {
            $masterIds = KategoriInfrastruktur::query()->pluck('id');
            $query->where(function (Builder $q) use ($masterIds) {
                $q->whereNull('laporan_kerusakan.kategori_id');
                if ($masterIds->isNotEmpty()) {
                    $q->orWhereNotIn('laporan_kerusakan.kategori_id', $masterIds);
                }
            });
        } else {
            $query->where('laporan_kerusakan.kategori_id', $resolvedCategory['kategori_id']);
        }

        return $query;
    }

    /**
     * @return array{
     *     total_laporan: int,
     *     menunggu_verifikasi: int,
     *     diproses: int,
     *     selesai: int,
     *     ditolak: int
     * }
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
}

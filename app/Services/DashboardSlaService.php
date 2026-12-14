<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use App\Services\Dashboard\DashboardKecamatanKpiService;
use App\Services\Dashboard\DashboardTrendService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardSlaService
{
    private const CATEGORY_PALETTE = ['#1F3A5F', '#0E7C86', '#F2A93B', '#10B981', '#6366F1', '#EC4899', '#8B5CF6'];

    public function __construct(
        protected ?DashboardTrendService $trendService = null,
        protected ?DashboardKecamatanKpiService $kecamatanKpiService = null,
    ) {
        $this->trendService ??= new DashboardTrendService();
        $this->kecamatanKpiService ??= new DashboardKecamatanKpiService();
    }

    /**
     * Ambil seluruh metrik ringkasan SLA dan performa eksekutif.
     *
     * @return array<string, mixed>
     */
    public function getExecutiveMetrics(?int $days = null): array
    {
        $since = ($days !== null && $days > 0) ? now()->subDays($days) : null;
        $sqlExpr = $this->resolveDriverSqlExpressions(DB::getDriverName());
        $counts = $this->countLaporanStatuses($since);
        $sla = $this->calculateSlaCompliance($since, $sqlExpr['date_check']);
        $rating = $this->calculateRatingSummary($since);

        return array_merge($counts, $sla, $rating, [
            'avg_verifikasi_jam' => $this->calculateAvgVerifikasiJam($since, $sqlExpr['diff_hour']),
            'avg_penyelesaian_hari' => $this->calculateAvgPenyelesaianHari($since, $sqlExpr['diff_hari']),
        ]);
    }

    /**
     * Dapatkan data tren laporan 6 bulan terakhir untuk Chart.js line chart.
     *
     * @return array{labels: string[], masuk: int[], selesai: int[]}
     */
    public function getMonthlyTrendChartData(): array
    {
        $labels = [];
        $masukData = [];
        $selesaiData = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            $labels[] = $date->translatedFormat('M Y');
            $masukData[] = LaporanKerusakan::whereBetween('created_at', [$start, $end])->count();
            $selesaiData[] = LaporanKerusakan::where('status', 'selesai')
                ->whereBetween('selesai_at', [$start, $end])
                ->count();
        }

        return [
            'labels' => $labels,
            'masuk' => $masukData,
            'selesai' => $selesaiData,
        ];
    }

    /**
     * PBI-34: Delegasi pengambilan data grafik tren per periode.
     *
     * @return array<string, mixed>
     */
    public function getTrendChartData(
        string $periode = 'bulanan',
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null
    ): array {
        return $this->trendService->getTrendChartData($periode, $tanggalMulai, $tanggalAkhir);
    }

    /**
     * Dapatkan distribusi laporan per kategori untuk Chart.js doughnut chart.
     *
     * @return array{labels: string[], data: int[], colors: string[]}
     */
    public function getCategoryDistributionChartData(): array
    {
        $kategoriList = KategoriInfrastruktur::withCount('laporan')->get();
        $labels = $kategoriList->pluck('nama_kategori')->all();

        return [
            'labels' => $labels,
            'data' => $kategoriList->pluck('laporan_count')->all(),
            'colors' => array_slice(self::CATEGORY_PALETTE, 0, count($labels)),
        ];
    }

    /**
     * Dapatkan top kecamatan dengan laporan terbanyak untuk Chart.js bar chart.
     *
     * @return array{labels: string[], data: int[], selesai: int[]}
     */
    public function getTopKecamatanChartData(int $limit = 6): array
    {
        $topKecamatan = Kecamatan::withCount([
            'laporan',
            'laporan as selesai_count' => fn ($q) => $q->where('status', 'selesai'),
        ])
            ->orderByDesc('laporan_count')
            ->limit($limit)
            ->get();

        return [
            'labels' => $topKecamatan->pluck('nama_kecamatan')->all(),
            'data' => $topKecamatan->pluck('laporan_count')->all(),
            'selesai' => $topKecamatan->pluck('selesai_count')->all(),
        ];
    }

    /**
     * Dapatkan sebaran kepuasan bintang 1-5 untuk Chart.js.
     *
     * @return array{labels: string[], data: int[]}
     */
    public function getRatingDistributionChartData(): array
    {
        $ratings = UmpanBalik::select('rating', DB::raw('count(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->all();

        $labels = ['1 Bintang', '2 Bintang', '3 Bintang', '4 Bintang', '5 Bintang'];
        $data = array_map(fn (int $star) => $ratings[$star] ?? 0, range(1, 5));

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Ringkasan performa seluruh kecamatan untuk tabel analitik eksekutif.
     */
    public function getKecamatanPerformanceSummary(): Collection
    {
        return Kecamatan::withCount([
            'laporan',
            'laporan as menunggu_count' => fn ($q) => $q->where('status', 'menunggu_verifikasi'),
            'laporan as diproses_count' => fn ($q) => $q->where('status', 'diproses'),
            'laporan as selesai_count' => fn ($q) => $q->where('status', 'selesai'),
        ])
            ->orderByDesc('laporan_count')
            ->get()
            ->map(function ($kec) {
                $kec->persentase_selesai = $kec->laporan_count > 0
                    ? round(($kec->selesai_count / $kec->laporan_count) * 100, 1)
                    : 0;

                return $kec;
            });
    }

    /**
     * PBI-35: Delegasi pengambilan data Tabel Ranking Kecamatan.
     *
     * @return array<string, mixed>
     */
    public function getKecamatanRankingData(?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        return $this->kecamatanKpiService->getKecamatanRankingData($tanggalMulai, $tanggalAkhir);
    }

    /**
     * PBI-36: Delegasi pengambilan data Indikator KPI Dinas.
     *
     * @return array<string, mixed>
     */
    public function getKpiDinasData(?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        return $this->kecamatanKpiService->getKpiDinasData($tanggalMulai, $tanggalAkhir);
    }

    /**
     * @return array{diff_hour: string, diff_hari: string, date_check: string}
     */
    private function resolveDriverSqlExpressions(string $driver): array
    {
        $map = [
            'pgsql' => [
                'diff_hour' => 'EXTRACT(EPOCH FROM (rv.verified_at - l.created_at)) / 3600',
                'diff_hari' => 'EXTRACT(EPOCH FROM (selesai_at - created_at)) / 86400',
                'date_check' => 'CAST(selesai_at AS DATE) <= tenggat_waktu',
            ],
            'sqlite' => [
                'diff_hour' => "(strftime('%s', rv.verified_at) - strftime('%s', l.created_at)) / 3600",
                'diff_hari' => "(strftime('%s', selesai_at) - strftime('%s', created_at)) / 86400",
                'date_check' => 'date(selesai_at) <= tenggat_waktu',
            ],
            'mysql' => [
                'diff_hour' => 'TIMESTAMPDIFF(HOUR, l.created_at, rv.verified_at)',
                'diff_hari' => 'TIMESTAMPDIFF(HOUR, created_at, selesai_at) / 24',
                'date_check' => 'DATE(selesai_at) <= tenggat_waktu',
            ],
        ];

        return $map[$driver] ?? $map['mysql'];
    }

    /**
     * @return array{total_laporan: int, menunggu: int, diproses: int, selesai: int, ditolak: int, persentase_selesai: float|int}
     */
    private function countLaporanStatuses(?Carbon $since): array
    {
        $summary = $this->kecamatanKpiService->queryStatusSummary($since);
        $total = (int) ($summary->total_masuk ?? 0);
        $selesai = (int) ($summary->total_selesai ?? 0);

        return [
            'total_laporan' => $total,
            'menunggu' => (int) ($summary->total_menunggu ?? 0),
            'diproses' => (int) ($summary->total_diproses ?? 0),
            'selesai' => $selesai,
            'ditolak' => (int) ($summary->total_ditolak ?? 0),
            'persentase_selesai' => $total > 0 ? round(($selesai / $total) * 100, 1) : 0,
        ];
    }

    private function calculateAvgVerifikasiJam(?Carbon $since, string $diffHourSql): float
    {
        $waktuVerifikasiSub = DB::table('riwayat_status')
            ->select('laporan_id', DB::raw('MIN(created_at) as verified_at'))
            ->whereIn('status', ['diproses', 'ditolak'])
            ->groupBy('laporan_id');

        $avg = DB::table('laporan_kerusakan as l')
            ->joinSub($waktuVerifikasiSub, 'rv', fn ($join) => $join->on('l.id', '=', 'rv.laporan_id'))
            ->when($since, fn ($q) => $q->where('l.created_at', '>=', $since))
            ->selectRaw("AVG({$diffHourSql}) as avg_jam")
            ->value('avg_jam');

        return $avg !== null ? round((float) $avg, 1) : 0;
    }

    private function calculateAvgPenyelesaianHari(?Carbon $since, string $diffHariSql): float
    {
        $avg = LaporanKerusakan::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->where('status', 'selesai')
            ->whereNotNull('selesai_at')
            ->selectRaw("AVG({$diffHariSql}) as avg_hari")
            ->value('avg_hari');

        return $avg !== null ? round((float) $avg, 1) : 0;
    }

    /**
     * @return array{kepatuhan_sla: float, disposisi_tepat_waktu: int, total_disposisi_selesai: int}
     */
    private function calculateSlaCompliance(?Carbon $since, string $dateCheckSql): array
    {
        $query = DisposisiPenugasan::query()
            ->where('status_penugasan', 'selesai')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $totalSelesai = (clone $query)->count();
        $tepatWaktu = (clone $query)
            ->whereHas('laporan', fn ($q) => $q->whereNotNull('selesai_at')->whereRaw($dateCheckSql))
            ->count();

        return [
            'kepatuhan_sla' => $totalSelesai > 0 ? round(($tepatWaktu / $totalSelesai) * 100, 1) : 100.0,
            'disposisi_tepat_waktu' => $tepatWaktu,
            'total_disposisi_selesai' => $totalSelesai,
        ];
    }

    /**
     * @return array{avg_rating: float|int, total_review: int}
     */
    private function calculateRatingSummary(?Carbon $since): array
    {
        $query = UmpanBalik::query()->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $totalReview = (clone $query)->count();

        return [
            'avg_rating' => $totalReview > 0 ? round((float) (clone $query)->avg('rating'), 1) : 0,
            'total_review' => $totalReview,
        ];
    }
}

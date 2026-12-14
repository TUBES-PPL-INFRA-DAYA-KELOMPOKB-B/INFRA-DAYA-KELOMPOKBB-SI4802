<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Services\Dashboard\DashboardFilterValidator;
use App\Services\DashboardSlaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardSlaService $dashboardSlaService,
        protected ?DashboardFilterValidator $filterValidator = null,
    ) {
        $this->filterValidator ??= new DashboardFilterValidator();
    }

    /**
     * Tampilkan dashboard utama sesuai peran pengguna (Warga, Petugas, Admin, atau Pimpinan).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isWarga()) {
            return $this->renderWargaDashboard($user->id);
        }

        if ($user->isPetugas()) {
            return redirect()->route('petugas.tugas.index');
        }

        return $this->renderExecutiveDashboard($request);
    }

    /**
     * PBI-34: Endpoint JSON Grafik Tren per Periode secara dinamis tanpa reload penuh.
     */
    public function trendData(Request $request): JsonResponse
    {
        $f = $this->filterValidator->extractTrendFilters($request);

        return $this->executeJsonEndpoint($request, fn () => $this->dashboardSlaService->getTrendChartData(
            $f['periode'],
            $f['tanggal_mulai'],
            $f['tanggal_akhir']
        ), [
            'validator' => $f['validator'],
            'sim_flags' => ['simulate_db_error'],
            'sim_code' => 'SIMULATED_DB_ERROR',
            'log_label' => 'Gagal memuat endpoint JSON Grafik Tren PBI-34',
            'error_message' => 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            'success_message' => fn (array $d): string => $d['is_empty']
                ? 'Belum terdapat data laporan pada periode yang dipilih.'
                : "Grafik tren periode {$d['periode_label']} berhasil dimuat.",
        ]);
    }

    /**
     * PBI-35: Endpoint JSON Tabel Ranking Kecamatan secara dinamis tanpa reload penuh.
     */
    public function rankingKecamatanData(Request $request): JsonResponse
    {
        $f = $this->filterValidator->extractDatePair($request, 'tanggal_mulai', 'tanggal_akhir', 'ranking');

        return $this->executeJsonEndpoint($request, fn () => $this->dashboardSlaService->getKecamatanRankingData(
            $f['tanggal_mulai'],
            $f['tanggal_akhir']
        ), [
            'validator' => $f['validator'],
            'sim_flags' => ['simulate_db_error', 'simulate_ranking_db_error'],
            'sim_code' => 'SIMULATED_RANKING_DB_ERROR',
            'log_label' => 'Gagal memuat endpoint JSON Tabel Ranking Kecamatan PBI-35',
            'error_message' => 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            'success_message' => fn (array $d): string => $d['is_empty']
                ? 'Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.'
                : "Tabel ranking {$d['total_kecamatan']} kecamatan berhasil dimuat ({$d['total_laporan']} aduan).",
        ]);
    }

    /**
     * PBI-36: Endpoint JSON Indikator KPI Dinas dan Distribusi Kecamatan tanpa reload penuh.
     */
    public function kpiDinasData(Request $request): JsonResponse
    {
        $f = $this->filterValidator->extractDatePair($request, 'tanggal_mulai', 'tanggal_akhir', 'kpi');

        return $this->executeJsonEndpoint($request, fn () => $this->dashboardSlaService->getKpiDinasData(
            $f['tanggal_mulai'],
            $f['tanggal_akhir']
        ), [
            'validator' => $f['validator'],
            'sim_flags' => ['simulate_db_error', 'simulate_kpi_db_error'],
            'sim_code' => 'SIMULATED_KPI_DB_ERROR',
            'log_label' => 'Gagal memuat endpoint JSON Indikator KPI Dinas PBI-36',
            'error_message' => 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            'success_message' => fn (array $d): string => $d['is_empty']
                ? 'Belum terdapat data laporan pada periode yang dipilih.'
                : "Data KPI dinas berhasil dimuat ({$d['jumlah_masuk']} laporan masuk, {$d['persentase_penyelesaian_label']} selesai).",
        ]);
    }

    private function renderWargaDashboard(int $wargaId): View
    {
        $baseQuery = LaporanKerusakan::where('warga_id', $wargaId);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu_verifikasi')->count(),
            'diproses' => (clone $baseQuery)->where('status', 'diproses')->count(),
            'selesai' => (clone $baseQuery)->where('status', 'selesai')->count(),
        ];

        $recentReports = LaporanKerusakan::with(['kategori', 'kelurahan.kecamatan'])
            ->where('warga_id', $wargaId)
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact('stats', 'recentReports'));
    }

    private function renderExecutiveDashboard(Request $request): View
    {
        $filterDays = $request->query('days');
        $days = is_numeric($filterDays) ? (int) $filterDays : null;
        $filters = $this->filterValidator->extractExecutiveFilters($request);
        $baseState = $this->filterValidator->buildExecutiveBaseState($days, $filters);

        try {
            $this->guardSimulatedDbError($request, ['simulate_db_error'], 'SIMULATED_DB_ERROR');
            $payload = array_merge($baseState, $this->loadExecutiveCoreData($days, $filters['trend']), $this->loadOptionalSections($request, $filters));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data Dashboard Analitik & Grafik Tren', ['error' => $e->getMessage()]);
            $payload = array_merge($baseState, $this->filterValidator->buildExecutiveDbFallback($filters));
        }

        return view('dashboard', $payload)->withErrors($filters['trend']['validator']);
    }

    /**
     * @param  array<string, mixed>  $trend
     * @return array<string, mixed>
     */
    private function loadExecutiveCoreData(?int $days, array $trend): array
    {
        return [
            'metrics' => $this->dashboardSlaService->getExecutiveMetrics($days),
            'trendData' => $trend['validator']->fails()
                ? $this->filterValidator->emptyTrendPayload($trend['periode'], $trend['tanggal_mulai'], $trend['tanggal_akhir'])
                : $this->dashboardSlaService->getTrendChartData($trend['periode'], $trend['tanggal_mulai'], $trend['tanggal_akhir']),
            'trendDbError' => null,
            'monthlyTrend' => $this->dashboardSlaService->getMonthlyTrendChartData(),
            'categoryDistribution' => $this->dashboardSlaService->getCategoryDistributionChartData(),
            'topKecamatan' => $this->dashboardSlaService->getTopKecamatanChartData(),
            'ratingDistribution' => $this->dashboardSlaService->getRatingDistributionChartData(),
            'kecamatanSummary' => $this->dashboardSlaService->getKecamatanPerformanceSummary(),
            'recentReports' => LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan', 'disposisi.petugas'])->latest()->limit(8)->get(),
        ];
    }

    /**
     * @param  array{trend: array<string, mixed>, ranking: array<string, mixed>, kpi: array<string, mixed>}  $filters
     * @return array<string, mixed>
     */
    private function loadOptionalSections(Request $request, array $filters): array
    {
        $r = $filters['ranking'];
        $rFallback = $this->filterValidator->emptyRankingPayload($r['tanggal_mulai'], $r['tanggal_akhir']);
        $ranking = $this->loadIsolatedSection($request, fn () => $r['validator']->fails()
            ? $rFallback
            : $this->dashboardSlaService->getKecamatanRankingData($r['tanggal_mulai'], $r['tanggal_akhir']), [
                'sim_flags' => ['simulate_ranking_db_error'],
                'sim_code' => 'SIMULATED_RANKING_DB_ERROR',
                'fallback' => $rFallback,
                'log_label' => 'Gagal memuat data Tabel Ranking Kecamatan PBI-35',
                'error_message' => 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            ]);

        $k = $filters['kpi'];
        $kFallback = $this->filterValidator->emptyKpiPayload($k['tanggal_mulai'], $k['tanggal_akhir']);
        $kpi = $this->loadIsolatedSection($request, fn () => $k['validator']->fails()
            ? $kFallback
            : $this->dashboardSlaService->getKpiDinasData($k['tanggal_mulai'], $k['tanggal_akhir']), [
                'sim_flags' => ['simulate_kpi_db_error'],
                'sim_code' => 'SIMULATED_KPI_DB_ERROR',
                'fallback' => $kFallback,
                'log_label' => 'Gagal memuat data Indikator KPI Dinas PBI-36',
                'error_message' => 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            ]);

        return [
            'rankingData' => $ranking['data'],
            'rankingDbError' => $ranking['db_error'],
            'kpiData' => $kpi['data'],
            'kpiDbError' => $kpi['db_error'],
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{data: array<string, mixed>, db_error: ?string}
     */
    private function loadIsolatedSection(Request $request, callable $loader, array $config): array
    {
        try {
            $this->guardSimulatedDbError($request, $config['sim_flags'], $config['sim_code']);

            return ['data' => $loader(), 'db_error' => null];
        } catch (\Throwable $e) {
            Log::error($config['log_label'], ['error' => $e->getMessage()]);

            return ['data' => $config['fallback'], 'db_error' => $config['error_message']];
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function executeJsonEndpoint(Request $request, callable $loader, array $config): JsonResponse
    {
        $validator = $config['validator'];
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $this->guardSimulatedDbError($request, $config['sim_flags'], $config['sim_code']);
            $data = $loader();

            return response()->json([
                'success' => true,
                'message' => $config['success_message']($data),
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error($config['log_label'], ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => $config['error_message'],
            ], 500);
        }
    }

    /**
     * @param  string[]  $flags
     */
    private function guardSimulatedDbError(Request $request, array $flags, string $code): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach ($flags as $flag) {
            if ($request->boolean($flag)) {
                throw new QueryException(config('database.default'), $code, [], new \Exception('Database connection unavailable'));
            }
        }
    }
}

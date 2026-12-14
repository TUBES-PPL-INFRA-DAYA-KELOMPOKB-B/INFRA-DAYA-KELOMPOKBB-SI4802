<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Services\DashboardSlaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardSlaService $dashboardSlaService
    ) {}

    /**
     * Tampilkan dashboard utama sesuai peran pengguna (Warga, Petugas, Admin, atau Pimpinan).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // 1. Dashboard Khusus Warga
        if ($user->isWarga()) {
            $stats = [
                'total' => LaporanKerusakan::where('warga_id', $user->id)->count(),
                'menunggu' => LaporanKerusakan::where('warga_id', $user->id)->where('status', 'menunggu_verifikasi')->count(),
                'diproses' => LaporanKerusakan::where('warga_id', $user->id)->where('status', 'diproses')->count(),
                'selesai' => LaporanKerusakan::where('warga_id', $user->id)->where('status', 'selesai')->count(),
            ];

            $recentReports = LaporanKerusakan::with(['kategori', 'kelurahan.kecamatan'])
                ->where('warga_id', $user->id)
                ->latest()
                ->limit(5)
                ->get();

            return view('dashboard', compact('stats', 'recentReports'));
        }

        // 2. Petugas dialihkan langsung ke antrean tugas lapangan jika mengakses dashboard
        if ($user->isPetugas()) {
            return redirect()->route('petugas.tugas.index');
        }

        // 3. Dashboard Eksekutif & Monitoring SLA (Admin & Pimpinan)
        $filterDays = $request->query('days');
        $days = is_numeric($filterDays) ? (int) $filterDays : null;

        // Validasi filter PBI-34: Grafik Tren per Periode
        $validator = $this->makeTrendValidator($request);
        $trendPeriode = $request->filled('periode') ? (string) $request->query('periode') : 'bulanan';
        $trendTanggalMulai = $request->filled('tanggal_mulai') ? (string) $request->query('tanggal_mulai') : null;
        $trendTanggalAkhir = $request->filled('tanggal_akhir') ? (string) $request->query('tanggal_akhir') : null;
        $trendError = null;
        $trendDbError = null;

        if ($validator->fails()) {
            $trendError = $validator->errors()->first();
            if (! in_array($trendPeriode, ['harian', 'mingguan', 'bulanan', 'tahunan'], true)) {
                $trendPeriode = 'bulanan';
            }
        }

        // Validasi filter PBI-35: Tabel Ranking Kecamatan
        $rankingTanggalMulai = $request->filled('ranking_tanggal_mulai') ? (string) $request->query('ranking_tanggal_mulai') : null;
        $rankingTanggalAkhir = $request->filled('ranking_tanggal_akhir') ? (string) $request->query('ranking_tanggal_akhir') : null;
        $rankingValidator = $this->makeRankingValidator($rankingTanggalMulai, $rankingTanggalAkhir);
        $rankingError = $rankingValidator->fails() ? $rankingValidator->errors()->first() : null;
        $rankingDbError = null;
        $rankingData = $this->emptyRankingPayload($rankingTanggalMulai, $rankingTanggalAkhir);

        // Validasi filter PBI-36: Indikator KPI Dinas
        $kpiTanggalMulai = $request->filled('kpi_tanggal_mulai') ? (string) $request->query('kpi_tanggal_mulai') : null;
        $kpiTanggalAkhir = $request->filled('kpi_tanggal_akhir') ? (string) $request->query('kpi_tanggal_akhir') : null;
        $kpiValidator = $this->makeRankingValidator($kpiTanggalMulai, $kpiTanggalAkhir);
        $kpiError = $kpiValidator->fails() ? $kpiValidator->errors()->first() : null;
        $kpiDbError = null;
        $kpiData = $this->emptyKpiPayload($kpiTanggalMulai, $kpiTanggalAkhir);

        try {
            if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
                throw new \Illuminate\Database\QueryException(
                    config('database.default'),
                    'SIMULATED_DB_ERROR',
                    [],
                    new \Exception('Database connection unavailable')
                );
            }

            $metrics = $this->dashboardSlaService->getExecutiveMetrics($days);
            $trendData = $validator->fails()
                ? $this->emptyTrendPayload($trendPeriode, $trendTanggalMulai, $trendTanggalAkhir)
                : $this->dashboardSlaService->getTrendChartData($trendPeriode, $trendTanggalMulai, $trendTanggalAkhir);
            $monthlyTrend = $this->dashboardSlaService->getMonthlyTrendChartData();
            $categoryDistribution = $this->dashboardSlaService->getCategoryDistributionChartData();
            $topKecamatan = $this->dashboardSlaService->getTopKecamatanChartData();
            $ratingDistribution = $this->dashboardSlaService->getRatingDistributionChartData();
            $kecamatanSummary = $this->dashboardSlaService->getKecamatanPerformanceSummary();

            // PBI-35: Ambil data Tabel Ranking Kecamatan dengan isolasi error tersendiri
            try {
                if (app()->environment('local', 'testing') && $request->boolean('simulate_ranking_db_error')) {
                    throw new \Illuminate\Database\QueryException(
                        config('database.default'),
                        'SIMULATED_RANKING_DB_ERROR',
                        [],
                        new \Exception('Database connection unavailable')
                    );
                }

                $rankingData = $rankingValidator->fails()
                    ? $this->emptyRankingPayload($rankingTanggalMulai, $rankingTanggalAkhir)
                    : $this->dashboardSlaService->getKecamatanRankingData($rankingTanggalMulai, $rankingTanggalAkhir);
            } catch (\Throwable $rankingEx) {
                Log::error('Gagal memuat data Tabel Ranking Kecamatan PBI-35', [
                    'error' => $rankingEx->getMessage(),
                ]);
                $rankingDbError = 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.';
                $rankingData = $this->emptyRankingPayload($rankingTanggalMulai, $rankingTanggalAkhir);
            }

            // PBI-36: Ambil data Indikator KPI Dinas dengan isolasi error tersendiri
            try {
                if (app()->environment('local', 'testing') && $request->boolean('simulate_kpi_db_error')) {
                    throw new \Illuminate\Database\QueryException(
                        config('database.default'),
                        'SIMULATED_KPI_DB_ERROR',
                        [],
                        new \Exception('Database connection unavailable')
                    );
                }

                $kpiData = $kpiValidator->fails()
                    ? $this->emptyKpiPayload($kpiTanggalMulai, $kpiTanggalAkhir)
                    : $this->dashboardSlaService->getKpiDinasData($kpiTanggalMulai, $kpiTanggalAkhir);
            } catch (\Throwable $kpiEx) {
                Log::error('Gagal memuat data Indikator KPI Dinas PBI-36', [
                    'error' => $kpiEx->getMessage(),
                ]);
                $kpiDbError = 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.';
                $kpiData = $this->emptyKpiPayload($kpiTanggalMulai, $kpiTanggalAkhir);
            }

            $recentReports = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan', 'disposisi.petugas'])
                ->latest()
                ->limit(8)
                ->get();
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data Dashboard Analitik & Grafik Tren', [
                'error' => $e->getMessage(),
            ]);

            $trendDbError = 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.';
            $rankingDbError = 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.';
            $kpiDbError = 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.';
            $metrics = [
                'total_laporan' => 0,
                'menunggu' => 0,
                'diproses' => 0,
                'selesai' => 0,
                'ditolak' => 0,
                'persentase_selesai' => 0,
                'avg_verifikasi_jam' => 0,
                'avg_penyelesaian_hari' => 0,
                'kepatuhan_sla' => 0,
                'disposisi_tepat_waktu' => 0,
                'total_disposisi_selesai' => 0,
                'avg_rating' => 0,
                'total_review' => 0,
            ];
            $trendData = $this->emptyTrendPayload($trendPeriode, $trendTanggalMulai, $trendTanggalAkhir);
            $rankingData = $this->emptyRankingPayload($rankingTanggalMulai, $rankingTanggalAkhir);
            $kpiData = $this->emptyKpiPayload($kpiTanggalMulai, $kpiTanggalAkhir);
            $monthlyTrend = ['labels' => [], 'masuk' => [], 'selesai' => []];
            $categoryDistribution = ['labels' => [], 'data' => [], 'colors' => []];
            $topKecamatan = ['labels' => [], 'data' => [], 'selesai' => []];
            $ratingDistribution = ['labels' => [], 'data' => []];
            $kecamatanSummary = collect();
            $recentReports = collect();
        }

        return view('dashboard', compact(
            'metrics',
            'trendData',
            'trendPeriode',
            'trendTanggalMulai',
            'trendTanggalAkhir',
            'trendError',
            'trendDbError',
            'rankingData',
            'rankingTanggalMulai',
            'rankingTanggalAkhir',
            'rankingError',
            'rankingDbError',
            'kpiData',
            'kpiTanggalMulai',
            'kpiTanggalAkhir',
            'kpiError',
            'kpiDbError',
            'monthlyTrend',
            'categoryDistribution',
            'topKecamatan',
            'ratingDistribution',
            'kecamatanSummary',
            'recentReports',
            'days'
        ))->withErrors($validator);
    }

    /**
     * PBI-34: Endpoint JSON untuk memperbarui Grafik Tren per Periode secara dinamis tanpa reload penuh.
     */
    public function trendData(Request $request): JsonResponse
    {
        $validator = $this->makeTrendValidator($request);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $periode = $request->filled('periode') ? (string) $request->query('periode') : 'bulanan';
        $tanggalMulai = $request->filled('tanggal_mulai') ? (string) $request->query('tanggal_mulai') : null;
        $tanggalAkhir = $request->filled('tanggal_akhir') ? (string) $request->query('tanggal_akhir') : null;

        try {
            if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
                throw new \Illuminate\Database\QueryException(
                    config('database.default'),
                    'SIMULATED_DB_ERROR',
                    [],
                    new \Exception('Database connection unavailable')
                );
            }

            $data = $this->dashboardSlaService->getTrendChartData($periode, $tanggalMulai, $tanggalAkhir);

            return response()->json([
                'success' => true,
                'message' => $data['is_empty']
                    ? 'Belum terdapat data laporan pada periode yang dipilih.'
                    : "Grafik tren periode {$data['periode_label']} berhasil dimuat.",
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal memuat endpoint JSON Grafik Tren PBI-34', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            ], 500);
        }
    }

    /**
     * Validator filter jenis periode & rentang tanggal PBI-34.
     */
    protected function makeTrendValidator(Request $request): \Illuminate\Validation\Validator
    {
        $tanggalAkhirRules = ['nullable', 'date_format:Y-m-d'];
        if ($request->filled('tanggal_mulai') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('tanggal_mulai'))) {
            $tanggalAkhirRules[] = 'after_or_equal:tanggal_mulai';
        }

        return Validator::make($request->query(), [
            'periode' => ['nullable', 'in:harian,mingguan,bulanan,tahunan'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => $tanggalAkhirRules,
        ], [
            'periode.in' => 'Jenis periode tidak valid. Pilih harian, mingguan, bulanan, atau tahunan.',
            'tanggal_mulai.date_format' => 'Format rentang tanggal tidak valid.',
            'tanggal_akhir.date_format' => 'Format rentang tanggal tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.',
        ]);
    }

    /**
     * Payload grafik tren kosong yang aman saat terjadi error validasi/database.
     *
     * @return array<string, mixed>
     */
    protected function emptyTrendPayload(string $periode, ?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        $periodeLabels = [
            'harian' => 'Harian',
            'mingguan' => 'Mingguan',
            'bulanan' => 'Bulanan',
            'tahunan' => 'Tahunan',
        ];

        return [
            'periode' => $periode,
            'periode_label' => $periodeLabels[$periode] ?? 'Bulanan',
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'labels' => [],
            'masuk' => [],
            'selesai' => [],
            'total_laporan' => 0,
            'total_selesai' => 0,
            'is_empty' => true,
            'items' => [],
        ];
    }

    /**
     * PBI-35: Endpoint JSON untuk memperbarui Tabel Ranking Kecamatan secara dinamis tanpa reload penuh.
     */
    public function rankingKecamatanData(Request $request): JsonResponse
    {
        $tanggalMulai = $request->filled('tanggal_mulai')
            ? (string) $request->query('tanggal_mulai')
            : ($request->filled('ranking_tanggal_mulai') ? (string) $request->query('ranking_tanggal_mulai') : null);
        $tanggalAkhir = $request->filled('tanggal_akhir')
            ? (string) $request->query('tanggal_akhir')
            : ($request->filled('ranking_tanggal_akhir') ? (string) $request->query('ranking_tanggal_akhir') : null);

        $validator = $this->makeRankingValidator($tanggalMulai, $tanggalAkhir);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            if (
                app()->environment('local', 'testing')
                && ($request->boolean('simulate_db_error') || $request->boolean('simulate_ranking_db_error'))
            ) {
                throw new \Illuminate\Database\QueryException(
                    config('database.default'),
                    'SIMULATED_RANKING_DB_ERROR',
                    [],
                    new \Exception('Database connection unavailable')
                );
            }

            $data = $this->dashboardSlaService->getKecamatanRankingData($tanggalMulai, $tanggalAkhir);

            return response()->json([
                'success' => true,
                'message' => $data['is_empty']
                    ? 'Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.'
                    : "Tabel ranking {$data['total_kecamatan']} kecamatan berhasil dimuat ({$data['total_laporan']} aduan).",
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal memuat endpoint JSON Tabel Ranking Kecamatan PBI-35', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            ], 500);
        }
    }

    /**
     * Validator filter periode tanggal PBI-35 (tanggal awal dan akhir diisi berpasangan).
     */
    protected function makeRankingValidator(?string $tanggalMulai, ?string $tanggalAkhir): \Illuminate\Validation\Validator
    {
        $tanggalAkhirRules = ['nullable', 'required_with:tanggal_mulai', 'date_format:Y-m-d'];
        if ($tanggalMulai !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
            $tanggalAkhirRules[] = 'after_or_equal:tanggal_mulai';
        }

        return Validator::make([
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
        ], [
            'tanggal_mulai' => ['nullable', 'required_with:tanggal_akhir', 'date_format:Y-m-d'],
            'tanggal_akhir' => $tanggalAkhirRules,
        ], [
            'tanggal_mulai.required_with' => 'Rentang tanggal tidak valid. Tanggal awal dan tanggal akhir harus diisi secara berpasangan.',
            'tanggal_akhir.required_with' => 'Rentang tanggal tidak valid. Tanggal awal dan tanggal akhir harus diisi secara berpasangan.',
            'tanggal_mulai.date_format' => 'Format rentang tanggal tidak valid.',
            'tanggal_akhir.date_format' => 'Format rentang tanggal tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.',
        ]);
    }

    /**
     * Payload ranking kecamatan kosong yang aman saat terjadi error validasi/database.
     *
     * @return array<string, mixed>
     */
    protected function emptyRankingPayload(?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'total_kecamatan' => 0,
            'total_laporan' => 0,
            'is_empty' => true,
            'items' => [],
        ];
    }

    /**
     * PBI-36: Endpoint JSON untuk memperbarui seluruh Indikator KPI Dinas dan
     * Grafik Distribusi Kecamatan secara bersamaan tanpa reload penuh.
     */
    public function kpiDinasData(Request $request): JsonResponse
    {
        $tanggalMulai = $request->filled('tanggal_mulai')
            ? (string) $request->query('tanggal_mulai')
            : ($request->filled('kpi_tanggal_mulai') ? (string) $request->query('kpi_tanggal_mulai') : null);
        $tanggalAkhir = $request->filled('tanggal_akhir')
            ? (string) $request->query('tanggal_akhir')
            : ($request->filled('kpi_tanggal_akhir') ? (string) $request->query('kpi_tanggal_akhir') : null);

        $validator = $this->makeRankingValidator($tanggalMulai, $tanggalAkhir);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            if (
                app()->environment('local', 'testing')
                && ($request->boolean('simulate_db_error') || $request->boolean('simulate_kpi_db_error'))
            ) {
                throw new \Illuminate\Database\QueryException(
                    config('database.default'),
                    'SIMULATED_KPI_DB_ERROR',
                    [],
                    new \Exception('Database connection unavailable')
                );
            }

            $data = $this->dashboardSlaService->getKpiDinasData($tanggalMulai, $tanggalAkhir);

            return response()->json([
                'success' => true,
                'message' => $data['is_empty']
                    ? 'Belum terdapat data laporan pada periode yang dipilih.'
                    : "Data KPI dinas berhasil dimuat ({$data['jumlah_masuk']} laporan masuk, {$data['persentase_penyelesaian_label']} selesai).",
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal memuat endpoint JSON Indikator KPI Dinas PBI-36', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            ], 500);
        }
    }

    /**
     * Payload KPI dinas kosong yang aman saat terjadi error validasi/database.
     *
     * @return array<string, mixed>
     */
    protected function emptyKpiPayload(?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'is_empty' => true,
            'jumlah_masuk' => 0,
            'jumlah_selesai' => 0,
            'jumlah_menunggu' => 0,
            'jumlah_diproses' => 0,
            'jumlah_ditolak' => 0,
            'persentase_penyelesaian' => null,
            'persentase_penyelesaian_label' => '-',
            'sla_configured' => false,
            'sla_persentase' => null,
            'sla_pesan' => 'Ketentuan SLA belum ditetapkan.',
            'distribusi_kecamatan' => [
                'total_kecamatan' => 0,
                'total_distribusi' => 0,
                'labels' => [],
                'data' => [],
                'items' => [],
            ],
        ];
    }
}

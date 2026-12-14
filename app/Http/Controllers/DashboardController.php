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

            $recentReports = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan', 'disposisi.petugas'])
                ->latest()
                ->limit(8)
                ->get();
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data Dashboard Analitik & Grafik Tren', [
                'error' => $e->getMessage(),
            ]);

            $trendDbError = 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.';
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
}

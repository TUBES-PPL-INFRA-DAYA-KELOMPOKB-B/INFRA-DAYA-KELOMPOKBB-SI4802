<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RekapKategoriService;
use App\Services\RekapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RekapKategoriController extends Controller
{
    public function __construct(
        protected RekapService $rekapService,
        protected RekapKategoriService $rekapKategoriService
    ) {}

    /**
     * Menampilkan halaman Rekapitulasi per Kategori (PBI-39) dengan tabel dan grafik konsisten.
     */
    public function index(Request $request): View|JsonResponse|Response
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $indexRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.index' : 'admin.rekap-kategori.index';
        $showRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.show' : 'admin.rekap-kategori.show';

        $hasExplicitPeriod = $request->query->has('tanggal_mulai') || $request->query->has('tanggal_akhir');
        $periodResult = $this->rekapService->validatePeriodInput(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $hasExplicitPeriod
        );

        if (! $periodResult['valid']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => reset($periodResult['errors']),
                    'errors' => collect($periodResult['errors'])->map(fn (string $msg): array => [$msg])->all(),
                ], 422);
            }

            return $this->renderInvalidPeriodResponse(
                $request,
                $periodResult['errors'],
                $isPimpinan,
                $indexRouteName,
                $showRouteName
            );
        }

        $activePeriod = [
            'tanggal_mulai' => $periodResult['tanggal_mulai'],
            'tanggal_akhir' => $periodResult['tanggal_akhir'],
        ];

        try {
            $summaryData = $this->rekapKategoriService->getCategorySummaryData(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            );
        } catch (\Throwable $e) {
            Log::error('Gagal memuat rekapitulasi per kategori', [
                'error' => $e->getMessage(),
                'periode' => $activePeriod,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal memuat rekapitulasi per kategori. Silakan coba lagi.',
                ], 500);
            }

            return response()->view('admin.rekap-kategori.index', [
                'filters' => $activePeriod,
                'activePeriod' => null,
                'activePeriodLabel' => null,
                'rows' => [],
                'chartData' => [],
                'overall' => null,
                'hasMasterCategories' => true,
                'noMasterAndNoReports' => false,
                'periodHasNoReports' => false,
                'updatedAtWib' => null,
                'isPimpinan' => $isPimpinan,
                'showRouteName' => $showRouteName,
                'resetRoute' => route($indexRouteName),
                'validationErrors' => [],
                'loadFailed' => true,
                'retryUrl' => $request->fullUrl(),
            ], 500);
        }

        $request->session()->put('rekap_kategori_last_valid_period', $activePeriod);

        if ($request->expectsJson()) {
            return $this->buildIndexJsonResponse($activePeriod, $summaryData);
        }

        return view('admin.rekap-kategori.index', [
            'filters' => $activePeriod,
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $this->rekapService->formatActivePeriodLabel(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            ),
            'rows' => $summaryData['rows'],
            'chartData' => $summaryData['chart'],
            'overall' => $summaryData['overall'],
            'hasMasterCategories' => $summaryData['has_master_categories'],
            'noMasterAndNoReports' => $summaryData['no_master_and_no_reports'],
            'periodHasNoReports' => $summaryData['period_has_no_reports'],
            'updatedAtWib' => $summaryData['updated_at_wib'],
            'isPimpinan' => $isPimpinan,
            'showRouteName' => $showRouteName,
            'resetRoute' => route($indexRouteName),
            'validationErrors' => [],
            'loadFailed' => false,
            'retryUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * Menampilkan rincian laporan dalam satu kategori pada periode aktif (PBI-39).
     */
    public function show(Request $request, string $kategori): View|RedirectResponse|JsonResponse|Response
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $indexRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.index' : 'admin.rekap-kategori.index';
        $showRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.show' : 'admin.rekap-kategori.show';
        $detailShowRouteName = $isPimpinan ? 'pimpinan.rekap.show' : 'admin.rekap.show';

        $hasExplicitPeriod = $request->query->has('tanggal_mulai') || $request->query->has('tanggal_akhir');
        $periodResult = $this->rekapService->validatePeriodInput(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $hasExplicitPeriod
        );

        $backToSummaryUrl = $periodResult['valid']
            ? route($indexRouteName, [
                'tanggal_mulai' => $periodResult['tanggal_mulai'],
                'tanggal_akhir' => $periodResult['tanggal_akhir'],
            ])
            : route($indexRouteName);

        // 1. Validasi kategori rincian (ID master atau penanda khusus tidak-tersedia) (AC39-24, TC39-21)
        $resolvedCategory = $this->rekapKategoriService->resolveCategoryParameter($kategori);
        if (! $resolvedCategory['valid']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Kategori tidak ditemukan.'], 404);
            }

            return response()->view('admin.rekap-kategori.show', [
                'kategoriMeta' => null,
                'notFound' => true,
                'loadFailed' => false,
                'validationErrors' => [],
                'activePeriod' => null,
                'activePeriodLabel' => null,
                'stats' => null,
                'laporanList' => null,
                'updatedAtWib' => null,
                'isPimpinan' => $isPimpinan,
                'detailShowRouteName' => $detailShowRouteName,
                'backToSummaryUrl' => $backToSummaryUrl,
                'retryUrl' => $request->fullUrl(),
            ], 404);
        }

        // 2. Validasi periode & parameter halaman (AC39-18, TC39-33)
        $validationErrors = $periodResult['errors'];
        $page = 1;
        if ($request->query->has('page')) {
            $rawPage = $request->query('page');
            if (! is_scalar($rawPage) || ! preg_match('/^[1-9]\d*$/', trim((string) $rawPage))) {
                $validationErrors['page'] = 'Nomor halaman tidak valid. Gunakan angka halaman minimal 1.';
            } else {
                $page = (int) trim((string) $rawPage);
            }
        }

        if ($validationErrors !== []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => reset($validationErrors),
                    'errors' => collect($validationErrors)->map(fn (string $msg): array => [$msg])->all(),
                ], 422);
            }

            return response()->view('admin.rekap-kategori.show', [
                'kategoriMeta' => $resolvedCategory,
                'notFound' => false,
                'loadFailed' => false,
                'validationErrors' => $validationErrors,
                'activePeriod' => null,
                'activePeriodLabel' => null,
                'stats' => null,
                'laporanList' => null,
                'updatedAtWib' => null,
                'isPimpinan' => $isPimpinan,
                'detailShowRouteName' => $detailShowRouteName,
                'backToSummaryUrl' => route($indexRouteName),
                'retryUrl' => $request->fullUrl(),
            ], 422);
        }

        $activePeriod = [
            'tanggal_mulai' => $periodResult['tanggal_mulai'],
            'tanggal_akhir' => $periodResult['tanggal_akhir'],
        ];

        try {
            $detailData = $this->rekapKategoriService->getCategoryDetailData(
                $resolvedCategory,
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir'],
                $page,
                RekapService::PER_PAGE
            );
        } catch (\Throwable $e) {
            Log::error('Gagal memuat rincian laporan kategori', [
                'kategori' => $kategori,
                'error' => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Gagal memuat rincian laporan kategori. Silakan coba lagi.'], 500);
            }

            return response()->view('admin.rekap-kategori.show', [
                'kategoriMeta' => $resolvedCategory,
                'notFound' => false,
                'loadFailed' => true,
                'validationErrors' => [],
                'activePeriod' => null,
                'activePeriodLabel' => null,
                'stats' => null,
                'laporanList' => null,
                'updatedAtWib' => null,
                'isPimpinan' => $isPimpinan,
                'detailShowRouteName' => $detailShowRouteName,
                'backToSummaryUrl' => $backToSummaryUrl,
                'retryUrl' => $request->fullUrl(),
            ], 500);
        }

        if ($detailData['redirect_to_page'] !== null) {
            $redirectParams = [
                'kategori' => $resolvedCategory['route_param'],
                'tanggal_mulai' => $activePeriod['tanggal_mulai'],
                'tanggal_akhir' => $activePeriod['tanggal_akhir'],
            ];
            if ($detailData['redirect_to_page'] > 1) {
                $redirectParams['page'] = $detailData['redirect_to_page'];
            }

            return redirect()->route($showRouteName, $redirectParams);
        }

        if ($request->expectsJson()) {
            $paginator = $detailData['laporanList'];

            return response()->json([
                'periode' => [
                    'tanggal_mulai' => $activePeriod['tanggal_mulai'],
                    'tanggal_akhir' => $activePeriod['tanggal_akhir'],
                    'label' => $this->rekapService->formatActivePeriodLabel(
                        $activePeriod['tanggal_mulai'],
                        $activePeriod['tanggal_akhir']
                    ),
                    'dasar_tanggal' => 'created_at',
                    'waktu_pembaruan_wib' => $detailData['updated_at_wib']->format('Y-m-d H:i:s').' WIB',
                ],
                'kategori' => [
                    'kategori_id' => $resolvedCategory['kategori_id'],
                    'nama_kategori' => $resolvedCategory['nama_kategori'],
                    'is_missing_group' => $resolvedCategory['is_missing_group'],
                ],
                'ringkasan_kategori' => $detailData['stats'],
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
                'data' => $paginator->getCollection()->map(function ($item) {
                    $namaKelurahan = $item->kelurahan?->nama_kelurahan;
                    $namaKecamatan = $item->kelurahan?->kecamatan?->nama_kecamatan;
                    $wilayah = ($namaKelurahan && $namaKecamatan)
                        ? "Kel. {$namaKelurahan}, Kec. {$namaKecamatan}"
                        : ($namaKelurahan ? "Kel. {$namaKelurahan} (Data wilayah tidak tersedia)" : 'Data wilayah tidak tersedia');

                    return [
                        'id' => $item->id,
                        'nomor_tiket' => $item->nomor_tiket,
                        'tanggal_laporan_wib' => $item->created_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->format('Y-m-d H:i:s').' WIB',
                        'judul' => $item->judul,
                        'wilayah' => $wilayah,
                        'status' => $item->status,
                        'created_at' => $item->created_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String(),
                    ];
                })->values(),
            ]);
        }

        return view('admin.rekap-kategori.show', [
            'kategoriMeta' => $resolvedCategory,
            'notFound' => false,
            'loadFailed' => false,
            'validationErrors' => [],
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $this->rekapService->formatActivePeriodLabel(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            ),
            'stats' => $detailData['stats'],
            'laporanList' => $detailData['laporanList'],
            'updatedAtWib' => $detailData['updated_at_wib'],
            'isPimpinan' => $isPimpinan,
            'detailShowRouteName' => $detailShowRouteName,
            'backToSummaryUrl' => $backToSummaryUrl,
            'retryUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * Merender respons HTTP 422 saat periode tidak valid tanpa menerapkan periode baru.
     *
     * @param  array<string, string>  $validationErrors
     */
    protected function renderInvalidPeriodResponse(
        Request $request,
        array $validationErrors,
        bool $isPimpinan,
        string $indexRouteName,
        string $showRouteName
    ): Response {
        $previousPeriod = $this->resolvePreviousValidPeriod($request);
        $rows = [];
        $chartData = [];
        $overall = null;
        $hasMasterCategories = true;
        $noMasterAndNoReports = false;
        $periodHasNoReports = false;
        $updatedAtWib = null;
        $activePeriod = null;
        $activePeriodLabel = null;
        $loadFailed = false;

        if ($previousPeriod !== null) {
            try {
                $summaryData = $this->rekapKategoriService->getCategorySummaryData(
                    $previousPeriod['tanggal_mulai'],
                    $previousPeriod['tanggal_akhir']
                );
                $rows = $summaryData['rows'];
                $chartData = $summaryData['chart'];
                $overall = $summaryData['overall'];
                $hasMasterCategories = $summaryData['has_master_categories'];
                $noMasterAndNoReports = $summaryData['no_master_and_no_reports'];
                $periodHasNoReports = $summaryData['period_has_no_reports'];
                $updatedAtWib = $summaryData['updated_at_wib'];
                $activePeriod = $previousPeriod;
                $activePeriodLabel = $this->rekapService->formatActivePeriodLabel(
                    $previousPeriod['tanggal_mulai'],
                    $previousPeriod['tanggal_akhir']
                );
            } catch (\Throwable $e) {
                Log::error('Gagal memuat periode sebelumnya pada rekapitulasi kategori', ['error' => $e->getMessage()]);
                $loadFailed = true;
            }
        }

        return response()->view('admin.rekap-kategori.index', [
            'filters' => [
                'tanggal_mulai' => $request->query('tanggal_mulai', $previousPeriod['tanggal_mulai'] ?? ''),
                'tanggal_akhir' => $request->query('tanggal_akhir', $previousPeriod['tanggal_akhir'] ?? ''),
            ],
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $activePeriodLabel,
            'rows' => $rows,
            'chartData' => $chartData,
            'overall' => $overall,
            'hasMasterCategories' => $hasMasterCategories,
            'noMasterAndNoReports' => $noMasterAndNoReports,
            'periodHasNoReports' => $periodHasNoReports,
            'updatedAtWib' => $updatedAtWib,
            'isPimpinan' => $isPimpinan,
            'showRouteName' => $showRouteName,
            'resetRoute' => route($indexRouteName),
            'validationErrors' => $validationErrors,
            'loadFailed' => $loadFailed,
            'retryUrl' => $request->fullUrl(),
        ], 422);
    }

    /**
     * @return array{tanggal_mulai: string, tanggal_akhir: string}|null
     */
    protected function resolvePreviousValidPeriod(Request $request): ?array
    {
        $appliedStart = $request->query('applied_mulai');
        $appliedEnd = $request->query('applied_akhir');

        if (is_string($appliedStart) && is_string($appliedEnd)) {
            $check = $this->rekapService->validatePeriodInput($appliedStart, $appliedEnd, true);
            if ($check['valid']) {
                return [
                    'tanggal_mulai' => $check['tanggal_mulai'],
                    'tanggal_akhir' => $check['tanggal_akhir'],
                ];
            }
        }

        $sessionPeriod = $request->session()->get('rekap_kategori_last_valid_period');
        if (is_array($sessionPeriod) && isset($sessionPeriod['tanggal_mulai'], $sessionPeriod['tanggal_akhir'])) {
            $check = $this->rekapService->validatePeriodInput(
                $sessionPeriod['tanggal_mulai'],
                $sessionPeriod['tanggal_akhir'],
                true
            );
            if ($check['valid']) {
                return [
                    'tanggal_mulai' => $check['tanggal_mulai'],
                    'tanggal_akhir' => $check['tanggal_akhir'],
                ];
            }
        }

        return null;
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @param  array<string, mixed>  $summaryData
     */
    protected function buildIndexJsonResponse(array $activePeriod, array $summaryData): JsonResponse
    {
        return response()->json([
            'periode' => [
                'tanggal_mulai' => $activePeriod['tanggal_mulai'],
                'tanggal_akhir' => $activePeriod['tanggal_akhir'],
                'label' => $this->rekapService->formatActivePeriodLabel(
                    $activePeriod['tanggal_mulai'],
                    $activePeriod['tanggal_akhir']
                ),
                'dasar_tanggal' => 'created_at',
                'status_dasar' => 'status_terbaru',
                'waktu_pembaruan_wib' => $summaryData['updated_at_wib']->format('Y-m-d H:i:s').' WIB',
            ],
            'ringkasan_keseluruhan' => $summaryData['overall'],
            'kategori' => $summaryData['rows'],
            'grafik' => $summaryData['chart'],
            'status_keadaan' => [
                'has_master_categories' => $summaryData['has_master_categories'],
                'no_master_and_no_reports' => $summaryData['no_master_and_no_reports'],
                'period_has_no_reports' => $summaryData['period_has_no_reports'],
            ],
        ]);
    }
}

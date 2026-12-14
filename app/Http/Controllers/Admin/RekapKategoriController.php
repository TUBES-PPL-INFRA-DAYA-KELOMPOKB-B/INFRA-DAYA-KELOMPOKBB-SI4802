<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RekapKategoriService;
use App\Services\RekapService;
use App\Support\Rekap\LaporanRekapTransformer;
use App\Support\Rekap\RekapControllerSupport;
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
        protected RekapKategoriService $rekapKategoriService,
        protected RekapControllerSupport $support,
        protected LaporanRekapTransformer $transformer,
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
                return $this->support->validationErrorJson($periodResult['errors']);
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
        $pageInfo = $this->support->validatePageNumber($request);
        $page = $pageInfo['page'];
        if ($pageInfo['error'] !== null) {
            $validationErrors['page'] = $pageInfo['error'];
        }

        if ($validationErrors !== []) {
            if ($request->expectsJson()) {
                return $this->support->validationErrorJson($validationErrors);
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
                'periode' => $this->support->buildPeriodeMeta($activePeriod, $detailData['updated_at_wib']),
                'kategori' => [
                    'kategori_id' => $resolvedCategory['kategori_id'],
                    'nama_kategori' => $resolvedCategory['nama_kategori'],
                    'is_missing_group' => $resolvedCategory['is_missing_group'],
                ],
                'ringkasan_kategori' => $detailData['stats'],
                'pagination' => $this->support->buildPaginationMeta($paginator),
                'data' => $paginator->getCollection()->map(
                    fn ($item): array => $this->transformer->toCategoryDetailRow($item)
                )->values(),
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
        return $this->support->resolvePreviousValidPeriod($request, 'rekap_kategori_last_valid_period');
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @param  array<string, mixed>  $summaryData
     */
    protected function buildIndexJsonResponse(array $activePeriod, array $summaryData): JsonResponse
    {
        return response()->json([
            'periode' => $this->support->buildPeriodeMeta($activePeriod, $summaryData['updated_at_wib']) + [
                'status_dasar' => 'status_terbaru',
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

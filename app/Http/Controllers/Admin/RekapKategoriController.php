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

    private function detailJson(array $activePeriod, array $resolvedCategory, array $detailData): JsonResponse
    {
        $paginator = $detailData['laporanList'];
        $rows = $paginator->getCollection();

        return response()->json([
            'periode' => $this->support->buildPeriodeMeta($activePeriod, $detailData['updated_at_wib']),
            'kategori' => [
                'kategori_id' => $resolvedCategory['kategori_id'],
                'nama_kategori' => $resolvedCategory['nama_kategori'],
                'is_missing_group' => $resolvedCategory['is_missing_group'],
            ],
            'ringkasan_kategori' => $detailData['stats'],
            'pagination' => $this->support->buildPaginationMeta($paginator),
            'data' => $rows->map(
                fn ($item): array => $this->transformer->toCategoryDetailRow($item)
            )->values(),
        ]);
    }

    private function period(Request $request): array
    {
        $hasExplicitPeriod = $request->query->has('tanggal_mulai') || $request->query->has('tanggal_akhir');
        return $this->rekapService->validatePeriodInput(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $hasExplicitPeriod
        );

    }

    private function detailDefaults(Request $request, string $backToSummaryUrl): array
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $detailShowRouteName = $isPimpinan ? 'pimpinan.rekap.show' : 'admin.rekap.show';

        return [
            'kategoriMeta' => null,
            'notFound' => false,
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
        ];
    }

    /**
     * Menampilkan halaman Rekapitulasi per Kategori (PBI-39) dengan tabel dan grafik konsisten.
     */
    public function index(Request $request): View|JsonResponse|Response
    {
        $periodResult = $this->period($request);

        if (! $periodResult['valid']) {
            if ($request->expectsJson()) {
                return $this->support->validationErrorJson($periodResult['errors']);
            }

            return $this->renderInvalidPeriodResponse($request, $periodResult['errors']);
        }

        $activePeriod = $this->dates($periodResult);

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
                ...$this->indexDefaults($request, $activePeriod),
                'loadFailed' => true,
            ], 500);
        }

        $request->session()->put('rekap_kategori_last_valid_period', $activePeriod);

        if ($request->expectsJson()) {
            return $this->buildIndexJsonResponse($activePeriod, $summaryData);
        }

        return view('admin.rekap-kategori.index', [
            ...$this->indexDefaults($request, $activePeriod),
            ...$this->summaryFields($activePeriod, $summaryData),
        ]);
    }

    private function indexDefaults(Request $request, array $filters): array
    {
        $isPimpinan = $request->routeIs('pimpinan.*');

        return [
            'filters' => $filters,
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
            'showRouteName' => $this->categoryRoute($request, 'show'),
            'resetRoute' => route($this->categoryRoute($request, 'index')),
            'validationErrors' => [],
            'loadFailed' => false,
            'retryUrl' => $request->fullUrl(),
        ];
    }

    private function summaryFields(array $activePeriod, array $summaryData): array
    {
        return [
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
        ];
    }

    /**
     * Menampilkan rincian laporan dalam satu kategori pada periode aktif (PBI-39).
     */
    public function show(Request $request, string $kategori): View|RedirectResponse|JsonResponse|Response
    {
        $indexRouteName = $this->categoryRoute($request, 'index');
        $periodResult = $this->period($request);
        $activePeriod = $periodResult['valid'] ? $this->dates($periodResult) : [];
        $backToSummaryUrl = route($indexRouteName, $activePeriod);

        // 1. Validasi kategori rincian (ID master atau penanda khusus tidak-tersedia) (AC39-24, TC39-21)
        $resolvedCategory = $this->rekapKategoriService->resolveCategoryParameter($kategori);
        if (! $resolvedCategory['valid']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Kategori tidak ditemukan.'], 404);
            }

            return response()->view('admin.rekap-kategori.show', [
                ...$this->detailDefaults($request, $backToSummaryUrl),
                'notFound' => true,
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
                ...$this->detailDefaults($request, route($indexRouteName)),
                'kategoriMeta' => $resolvedCategory, 'validationErrors' => $validationErrors,
            ], 422);
        }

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
                ...$this->detailDefaults($request, $backToSummaryUrl),
                'kategoriMeta' => $resolvedCategory, 'loadFailed' => true,
            ], 500);
        }

        if ($detailData['redirect_to_page'] !== null) {
            $params = ['kategori' => $resolvedCategory['route_param'], ...$activePeriod];
            if ($detailData['redirect_to_page'] > 1) {
                $params['page'] = $detailData['redirect_to_page'];
            }

            return redirect()->route($this->categoryRoute($request, 'show'), $params);
        }

        if ($request->expectsJson()) {
            return $this->detailJson($activePeriod, $resolvedCategory, $detailData);
        }

        return view('admin.rekap-kategori.show', [
            ...$this->detailDefaults($request, $backToSummaryUrl),
            'kategoriMeta' => $resolvedCategory,
            ...$this->detailFields($activePeriod, $detailData),
        ]);
    }

    private function categoryRoute(Request $request, string $action): string
    {
        $prefix = $request->routeIs('pimpinan.*') ? 'pimpinan' : 'admin';

        return "{$prefix}.rekap-kategori.{$action}";
    }

    private function dates(array $periodResult): array
    {
        return [
            'tanggal_mulai' => $periodResult['tanggal_mulai'],
            'tanggal_akhir' => $periodResult['tanggal_akhir'],
        ];
    }

    private function detailFields(array $activePeriod, array $detailData): array
    {
        return [
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $this->rekapService->formatActivePeriodLabel(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            ),
            'stats' => $detailData['stats'],
            'laporanList' => $detailData['laporanList'],
            'updatedAtWib' => $detailData['updated_at_wib'],
        ];
    }

    /**
     * Merender respons HTTP 422 saat periode tidak valid tanpa menerapkan periode baru.
     *
     * @param  array<string, string>  $validationErrors
     */
    private function renderInvalidPeriodResponse(Request $request, array $validationErrors): Response
    {
        $previousPeriod = $this->resolvePreviousValidPeriod($request);
        $data = $this->indexDefaults($request, [
            'tanggal_mulai' => $request->query('tanggal_mulai', $previousPeriod['tanggal_mulai'] ?? ''),
            'tanggal_akhir' => $request->query('tanggal_akhir', $previousPeriod['tanggal_akhir'] ?? ''),
        ]);
        $data['validationErrors'] = $validationErrors;

        if ($previousPeriod !== null) {
            try {
                $summaryData = $this->rekapKategoriService->getCategorySummaryData(
                    $previousPeriod['tanggal_mulai'],
                    $previousPeriod['tanggal_akhir']
                );
                $data = array_replace($data, $this->summaryFields($previousPeriod, $summaryData));
            } catch (\Throwable $e) {
                Log::error('Gagal memuat periode sebelumnya pada rekapitulasi kategori', ['error' => $e->getMessage()]);
                $data['loadFailed'] = true;
            }
        }

        return response()->view('admin.rekap-kategori.index', $data, 422);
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

<?php

namespace App\Support\Rekap;

use App\Services\RekapKategoriService;
use App\Services\RekapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Presenter respons HTML/JSON untuk RekapKategoriController.
 */
class RekapKategoriPresenter
{
    protected RekapService $rekapService;

    protected RekapControllerSupport $support;

    protected LaporanRekapTransformer $transformer;

    public function __construct(
        RekapService $rekapService,
        RekapControllerSupport $support,
        LaporanRekapTransformer $transformer
    ) {
        $this->rekapService = $rekapService;
        $this->support = $support;
        $this->transformer = $transformer;
    }

    /**
     * @return array<string, mixed>
     */
    public function validatePeriod(Request $request): array
    {
        $hasExplicit = $request->query->has('tanggal_mulai') || $request->query->has('tanggal_akhir');

        return $this->rekapService->validatePeriodInput(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $hasExplicit
        );
    }

    /**
     * @param  array<string, mixed>  $periodResult
     * @return array{page: int, errors: array<string, string>}
     */
    public function validateShowRequest(Request $request, array $periodResult): array
    {
        $errors = $periodResult['errors'];
        $pageInfo = $this->support->validatePageNumber($request);
        if ($pageInfo['error'] !== null) {
            $errors['page'] = $pageInfo['error'];
        }

        return ['page' => $pageInfo['page'], 'errors' => $errors];
    }

    /**
     * @param  array<string, mixed>  $periodResult
     * @return array{tanggal_mulai: string, tanggal_akhir: string}
     */
    public function extractPeriodPair(array $periodResult): array
    {
        return [
            'tanggal_mulai' => $periodResult['tanggal_mulai'],
            'tanggal_akhir' => $periodResult['tanggal_akhir'],
        ];
    }

    /**
     * @param  array{activePeriod: array{tanggal_mulai: string, tanggal_akhir: string}, summaryData: array<string, mixed>}  $payload
     */
    public function indexSuccess(Request $request, RekapKategoriContext $ctx, array $payload): View|JsonResponse
    {
        $activePeriod = $payload['activePeriod'];
        $summaryData = $payload['summaryData'];
        $request->session()->put('rekap_kategori_last_valid_period', $activePeriod);

        if ($request->expectsJson()) {
            return $this->buildIndexJson($activePeriod, $summaryData);
        }

        $overrides = $this->summaryFields($activePeriod, $summaryData);
        $overrides['filters'] = $activePeriod;

        return view('admin.rekap-kategori.index', $this->baseIndexViewData($ctx, $overrides));
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     */
    public function indexFailure(Request $request, RekapKategoriContext $ctx, array $activePeriod): JsonResponse|Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Gagal memuat rekapitulasi per kategori. Silakan coba lagi.'], 500);
        }

        return response()->view('admin.rekap-kategori.index', $this->baseIndexViewData($ctx, [
            'filters' => $activePeriod,
            'loadFailed' => true,
        ]), 500);
    }

    /**
     * @param  array{errors: array<string, string>, service: RekapKategoriService}  $payload
     */
    public function invalidPeriod(Request $request, RekapKategoriContext $ctx, array $payload): JsonResponse|Response
    {
        $errors = $payload['errors'];
        if ($request->expectsJson()) {
            return $this->support->validationErrorJson($errors);
        }

        $previousPeriod = $this->support->resolvePreviousValidPeriod($request, 'rekap_kategori_last_valid_period');
        $overrides = $this->loadPreviousSummaryOverrides($request, $previousPeriod, $payload['service']);
        $overrides['validationErrors'] = $errors;

        return response()->view('admin.rekap-kategori.index', $this->baseIndexViewData($ctx, $overrides), 422);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function showError(Request $request, RekapKategoriContext $ctx, array $options): JsonResponse|Response
    {
        $status = (int) $options['status'];
        if ($request->expectsJson()) {
            return isset($options['errors'])
                ? $this->support->validationErrorJson($options['errors'])
                : response()->json(['message' => $options['message']], $status);
        }

        $viewData = $this->baseShowViewData($ctx, $options['backUrl'], $options['overrides']);

        return response()->view('admin.rekap-kategori.show', $viewData, $status);
    }

    /**
     * @param  array{resolvedCategory: array<string, mixed>, activePeriod: array{tanggal_mulai: string, tanggal_akhir: string}, targetPage: int}  $payload
     */
    public function showRedirectPage(RekapKategoriContext $ctx, array $payload): RedirectResponse
    {
        $params = [
            'kategori' => $payload['resolvedCategory']['route_param'],
            'tanggal_mulai' => $payload['activePeriod']['tanggal_mulai'],
            'tanggal_akhir' => $payload['activePeriod']['tanggal_akhir'],
        ];
        if ($payload['targetPage'] > 1) {
            $params['page'] = $payload['targetPage'];
        }

        return redirect()->route($ctx->showRouteName, $params);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function showSuccess(Request $request, RekapKategoriContext $ctx, array $payload): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return $this->buildShowJson($payload);
        }

        $activePeriod = $payload['activePeriod'];
        $detailData = $payload['detailData'];

        return view('admin.rekap-kategori.show', $this->baseShowViewData($ctx, $payload['backUrl'], [
            'kategoriMeta' => $payload['resolvedCategory'],
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $this->rekapService->formatActivePeriodLabel($activePeriod['tanggal_mulai'], $activePeriod['tanggal_akhir']),
            'stats' => $detailData['stats'],
            'laporanList' => $detailData['laporanList'],
            'updatedAtWib' => $detailData['updated_at_wib'],
        ]));
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}|null  $previousPeriod
     * @return array<string, mixed>
     */
    protected function loadPreviousSummaryOverrides(Request $request, ?array $previousPeriod, RekapKategoriService $service): array
    {
        $overrides = [
            'filters' => [
                'tanggal_mulai' => $request->query('tanggal_mulai', $previousPeriod['tanggal_mulai'] ?? ''),
                'tanggal_akhir' => $request->query('tanggal_akhir', $previousPeriod['tanggal_akhir'] ?? ''),
            ],
        ];
        if ($previousPeriod === null) {
            return $overrides;
        }

        try {
            $summary = $service->getCategorySummaryData($previousPeriod['tanggal_mulai'], $previousPeriod['tanggal_akhir']);

            return array_merge($overrides, $this->summaryFields($previousPeriod, $summary));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat periode sebelumnya pada rekapitulasi kategori', ['error' => $e->getMessage()]);
            $overrides['loadFailed'] = true;

            return $overrides;
        }
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @param  array<string, mixed>  $summaryData
     * @return array<string, mixed>
     */
    protected function summaryFields(array $activePeriod, array $summaryData): array
    {
        return [
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $this->rekapService->formatActivePeriodLabel($activePeriod['tanggal_mulai'], $activePeriod['tanggal_akhir']),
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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function baseIndexViewData(RekapKategoriContext $ctx, array $overrides): array
    {
        return array_merge([
            'filters' => [],
            'activePeriod' => null,
            'activePeriodLabel' => null,
            'rows' => [],
            'chartData' => [],
            'overall' => null,
            'hasMasterCategories' => true,
            'noMasterAndNoReports' => false,
            'periodHasNoReports' => false,
            'updatedAtWib' => null,
            'isPimpinan' => $ctx->isPimpinan,
            'showRouteName' => $ctx->showRouteName,
            'resetRoute' => $ctx->resetRoute,
            'validationErrors' => [],
            'loadFailed' => false,
            'retryUrl' => $ctx->retryUrl,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function baseShowViewData(RekapKategoriContext $ctx, string $backUrl, array $overrides): array
    {
        return array_merge([
            'kategoriMeta' => null,
            'notFound' => false,
            'loadFailed' => false,
            'validationErrors' => [],
            'activePeriod' => null,
            'activePeriodLabel' => null,
            'stats' => null,
            'laporanList' => null,
            'updatedAtWib' => null,
            'isPimpinan' => $ctx->isPimpinan,
            'detailShowRouteName' => $ctx->detailShowRouteName,
            'backToSummaryUrl' => $backUrl,
            'retryUrl' => $ctx->retryUrl,
        ], $overrides);
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @param  array<string, mixed>  $summaryData
     */
    protected function buildIndexJson(array $activePeriod, array $summaryData): JsonResponse
    {
        return response()->json([
            'periode' => $this->support->buildPeriodeMeta($activePeriod, $summaryData['updated_at_wib']) + ['status_dasar' => 'status_terbaru'],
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

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function buildShowJson(array $payload): JsonResponse
    {
        $detailData = $payload['detailData'];
        $category = $payload['resolvedCategory'];
        $paginator = $detailData['laporanList'];
        $rows = $paginator->getCollection()->map(fn ($item): array => $this->transformer->toCategoryDetailRow($item));

        return response()->json([
            'periode' => $this->support->buildPeriodeMeta($payload['activePeriod'], $detailData['updated_at_wib']),
            'kategori' => [
                'kategori_id' => $category['kategori_id'],
                'nama_kategori' => $category['nama_kategori'],
                'is_missing_group' => $category['is_missing_group'],
            ],
            'ringkasan_kategori' => $detailData['stats'],
            'pagination' => $this->support->buildPaginationMeta($paginator),
            'data' => $rows->values(),
        ]);
    }
}

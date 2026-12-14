<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanRekapExport;
use App\Http\Controllers\Controller;
use App\Services\RekapExportService;
use App\Services\RekapService;
use App\Support\Rekap\InvalidRekapInputContext;
use App\Support\Rekap\LaporanRekapTransformer;
use App\Support\Rekap\RekapControllerSupport;
use App\Support\Rekap\RekapFilterInput;
use App\Support\Rekap\RekapRouteContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RekapController extends Controller
{
    public function __construct(
        protected RekapService $rekapService,
        protected RekapExportService $rekapExportService,
        protected RekapControllerSupport $support,
        protected LaporanRekapTransformer $transformer,
    ) {}

    /**
     * Menampilkan antarmuka rekap laporan periodik (PBI-37) dengan filter periode WIB dan pratinjau tabel.
     */
    public function index(Request $request): View|RedirectResponse|JsonResponse|Response
    {
        $routeContext = RekapRouteContext::fromRequest($request);
        [$validationErrors, $periodResult, $page] = $this->validateIndexRequest($request);
        $filterInput = RekapFilterInput::fromRequest($request, page: $page);

        if ($validationErrors !== []) {
            return $request->expectsJson()
                ? $this->support->validationErrorJson($validationErrors)
                : $this->renderInvalidInputResponse(new InvalidRekapInputContext(
                    $request,
                    $validationErrors,
                    $filterInput,
                    $routeContext
                ));
        }

        $activeFilter = $filterInput->withPeriod($periodResult['tanggal_mulai'], $periodResult['tanggal_akhir']);

        try {
            $rekapData = $this->rekapService->getRekapData($activeFilter->toFiltersArray(), $page, RekapService::PER_PAGE);
            $filterOptions = $this->rekapService->getFilterOptions();
        } catch (\Throwable $e) {
            return $this->handleIndexLoadFailure($request, $activeFilter, $routeContext, $e);
        }

        if ($rekapData['redirect_to_page'] !== null) {
            return redirect()->route(
                $routeContext->indexRouteName,
                $activeFilter->toQueryParams($rekapData['redirect_to_page'])
            );
        }

        $activePeriod = ['tanggal_mulai' => $activeFilter->tanggalMulai, 'tanggal_akhir' => $activeFilter->tanggalAkhir];
        $request->session()->put('rekap_last_valid_period', $activePeriod);

        if ($request->expectsJson()) {
            return $this->buildIndexJsonResponse($activeFilter, $rekapData);
        }

        return view('admin.rekap.index', $this->buildIndexViewData(
            $request,
            $routeContext,
            $activeFilter,
            $rekapData,
            $filterOptions
        ));
    }

    /**
     * Menampilkan detail laporan dalam mode baca-saja dari halaman rekap (AC37-16, AC37-24).
     */
    public function show(Request $request, string $id): View|JsonResponse|Response
    {
        $routeContext = RekapRouteContext::fromRequest($request);
        $backToRekapUrl = $this->buildBackToRekapUrl($request, $routeContext->indexRouteName);

        if (! ctype_digit($id) || (int) $id <= 0) {
            return $this->renderShowError($request, $routeContext, $backToRekapUrl, 404, 'Laporan tidak ditemukan.', notFound: true);
        }

        try {
            $laporan = $this->rekapService->findLaporanDetail((int) $id);
        } catch (\Throwable $e) {
            Log::error('Gagal memuat detail laporan rekap', ['id' => $id, 'error' => $e->getMessage()]);

            return $this->renderShowError($request, $routeContext, $backToRekapUrl, 500, 'Gagal memuat detail laporan. Silakan coba lagi.', loadFailed: true);
        }

        if ($laporan === null) {
            return $this->renderShowError($request, $routeContext, $backToRekapUrl, 404, 'Laporan tidak ditemukan.', notFound: true);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->transformer->toDetailData($laporan)]);
        }

        return view('admin.rekap.show', [
            'laporan' => $laporan,
            'notFound' => false,
            'loadFailed' => false,
            'backToRekapUrl' => $backToRekapUrl,
            'isPimpinan' => $routeContext->isPimpinan,
            'retryUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * Endpoint ekspor tervalidasi PBI-38 (PDF A4 landscape / XLSX dua lembar).
     */
    public function ekspor(Request $request): Response|JsonResponse
    {
        $validation = $this->rekapService->validateExportParameters(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $request->query('kategori_id'),
            $request->query('kecamatan_id'),
            $request->query('format')
        );

        if (! $validation['valid']) {
            return $this->support->validationErrorJson($validation['errors']);
        }

        $params = $validation['params'];
        $snapshotFilters = [
            'tanggal_mulai' => $params['tanggal_mulai'],
            'tanggal_akhir' => $params['tanggal_akhir'],
            'kategori_id' => $params['kategori_id'],
            'kecamatan_id' => $params['kecamatan_id'],
        ];

        try {
            $snapshot = $this->rekapService->getExportSnapshot($snapshotFilters);
            $document = $this->rekapExportService->generateDocument($snapshot, (string) $params['format']);
        } catch (\Throwable $e) {
            Log::error('Gagal mengekspor dokumen rekap laporan periodik', ['error' => $e->getMessage(), 'params' => $params]);

            return response()->json(['message' => 'Gagal menghasilkan dokumen ekspor. Silakan coba lagi.'], 500);
        }

        return response($document['bytes'], 200, [
            'Content-Type' => $document['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$document['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }

    /**
     * Mengunduh rekapitulasi data dalam format Microsoft Excel (.xlsx).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $this->extractExportFilterInput($request)->toFiltersArray();
        $filename = 'rekap-laporan-dsdabm-'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new LaporanRekapExport($filters, $this->rekapService), $filename);
    }

    /**
     * Menghasilkan dokumen laporan resmi dalam format PDF (A4 Landscape).
     */
    public function exportPdf(Request $request): Response
    {
        $filterInput = $this->extractExportFilterInput($request);
        $filters = $filterInput->toFiltersArray();
        $laporanList = $this->rekapService->getCollection($filters);
        $stats = $this->rekapService->getSummaryStats($filters);
        $filterLabels = $this->support->resolveFilterLabels($filterInput);
        $tanggalCetak = CarbonImmutable::now(RekapService::WIB_TIMEZONE)->locale('id')->translatedFormat('d F Y');
        $filename = 'rekap-laporan-dsdabm-'.now()->format('Ymd_His').'.pdf';

        $pdf = Pdf::loadView('admin.rekap.pdf', compact('laporanList', 'stats', 'filters', 'filterLabels', 'tanggalCetak'))
            ->setPaper('a4', 'landscape');

        return $request->query('download') === '1'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    /**
     * Merender halaman rekap dengan HTTP 422 saat input periode atau nomor halaman tidak valid.
     */
    protected function renderInvalidInputResponse(InvalidRekapInputContext $context): Response
    {
        $previousPeriod = $this->support->resolvePreviousValidPeriod($context->request, 'rekap_last_valid_period');
        [$rekapData, $filterOptions, $loadFailed] = $this->loadPreviousPeriodFallback($previousPeriod, $context->filterInput);

        $formFilters = array_merge([
            'tanggal_mulai' => $context->request->query('tanggal_mulai', $previousPeriod['tanggal_mulai'] ?? ''),
            'tanggal_akhir' => $context->request->query('tanggal_akhir', $previousPeriod['tanggal_akhir'] ?? ''),
        ], $context->filterInput->optionalArray());

        $activeFilter = $previousPeriod !== null
            ? $context->filterInput->withPeriod($previousPeriod['tanggal_mulai'], $previousPeriod['tanggal_akhir'])
            : $context->filterInput;

        $viewData = $this->buildIndexViewData(
            $context->request,
            $context->routeContext,
            $activeFilter,
            $rekapData,
            $filterOptions,
            activePeriodOverride: $previousPeriod,
            formFiltersOverride: $formFilters,
            validationErrors: $context->validationErrors,
            loadFailed: $loadFailed
        );

        return response()->view('admin.rekap.index', $viewData, 422);
    }

    /**
     * Membentuk respons JSON yang aman tanpa kata sandi, hash, atau informasi akun sensitif (AC37-24).
     *
     * @param  array<string, mixed>  $rekapData
     */
    protected function buildIndexJsonResponse(RekapFilterInput $filterInput, array $rekapData): JsonResponse
    {
        $paginator = $rekapData['laporanList'];
        $stats = $rekapData['stats'];

        return response()->json([
            'periode' => $this->support->buildPeriodeMeta(
                ['tanggal_mulai' => (string) $filterInput->tanggalMulai, 'tanggal_akhir' => (string) $filterInput->tanggalAkhir],
                $rekapData['updatedAtWib']
            ),
            'ringkasan' => [
                'total' => $stats['total'],
                'menunggu_verifikasi' => $stats['menunggu'],
                'diproses' => $stats['diproses'],
                'selesai' => $stats['selesai'],
                'ditolak' => $stats['ditolak'],
                'persentase_penyelesaian' => $stats['persentase_penyelesaian'],
                'persentase_label' => $stats['persentase_label'],
            ],
            'pagination' => $this->support->buildPaginationMeta($paginator),
            'data' => $paginator->getCollection()->map(
                fn ($item): array => $this->transformer->toIndexRow($item)
            )->values(),
        ]);
    }

    /**
     * Membangun URL Kembali ke Rekap yang mempertahankan periode, filter, dan halaman asal.
     */
    protected function buildBackToRekapUrl(Request $request, string $indexRouteName): string
    {
        $mulai = $request->query('tanggal_mulai');
        $akhir = $request->query('tanggal_akhir');
        $validPeriod = null;

        if (is_string($mulai) && is_string($akhir)) {
            $check = $this->rekapService->validatePeriodInput($mulai, $akhir, true);
            if ($check['valid']) {
                $validPeriod = [$check['tanggal_mulai'], $check['tanggal_akhir']];
            }
        }

        $pageInfo = $this->support->validatePageNumber($request);
        $page = $pageInfo['error'] === null ? $pageInfo['page'] : 1;
        $filterInput = RekapFilterInput::fromRequest(
            $request,
            $validPeriod[0] ?? null,
            $validPeriod[1] ?? null,
            $page
        );

        return route($indexRouteName, $filterInput->toQueryParams());
    }

    /**
     * @return array{0: array<string, string>, 1: array<string, mixed>, 2: int}
     */
    protected function validateIndexRequest(Request $request): array
    {
        $validationErrors = [];
        $pageInfo = $this->support->validatePageNumber($request);
        if ($pageInfo['error'] !== null) {
            $validationErrors['page'] = $pageInfo['error'];
        }

        $hasExplicitPeriod = $request->query->has('tanggal_mulai') || $request->query->has('tanggal_akhir');
        $periodResult = $this->rekapService->validatePeriodInput(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $hasExplicitPeriod
        );

        if (! $periodResult['valid']) {
            $validationErrors = array_merge($validationErrors, $periodResult['errors']);
        }

        return [$validationErrors, $periodResult, $pageInfo['page']];
    }

    protected function handleIndexLoadFailure(
        Request $request,
        RekapFilterInput $activeFilter,
        RekapRouteContext $routeContext,
        \Throwable $e
    ): JsonResponse|Response {
        Log::error('Gagal memuat data rekap laporan periodik', [
            'error' => $e->getMessage(),
            'periode' => ['tanggal_mulai' => $activeFilter->tanggalMulai, 'tanggal_akhir' => $activeFilter->tanggalAkhir],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Gagal memuat data rekap laporan. Silakan coba lagi.'], 500);
        }

        $viewData = $this->buildIndexViewData(
            $request,
            $routeContext,
            $activeFilter,
            rekapData: null,
            filterOptions: ['kecamatanList' => collect(), 'kategoriList' => collect()],
            activePeriodOverride: null,
            formFiltersOverride: $activeFilter->toFiltersArray(),
            validationErrors: [],
            loadFailed: true
        );

        return response()->view('admin.rekap.index', $viewData, 500);
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}|null  $previousPeriod
     * @return array{0: ?array<string, mixed>, 1: array<string, mixed>, 2: bool}
     */
    protected function loadPreviousPeriodFallback(?array $previousPeriod, RekapFilterInput $filterInput): array
    {
        try {
            $filterOptions = $this->rekapService->getFilterOptions();
            if ($previousPeriod === null) {
                return [null, $filterOptions, false];
            }

            $prevFilter = $filterInput->withPeriod($previousPeriod['tanggal_mulai'], $previousPeriod['tanggal_akhir']);
            $rekapData = $this->rekapService->getRekapData($prevFilter->toFiltersArray(), 1, RekapService::PER_PAGE);

            return [$rekapData, $filterOptions, false];
        } catch (\Throwable $e) {
            Log::error('Gagal memuat periode valid sebelumnya saat input invalid', ['error' => $e->getMessage()]);

            return [null, ['kecamatanList' => collect(), 'kategoriList' => collect()], true];
        }
    }

    /**
     * @param  array<string, mixed>|null  $rekapData
     * @param  array<string, mixed>  $filterOptions
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}|null  $activePeriodOverride
     * @param  array<string, mixed>|null  $formFiltersOverride
     * @param  array<string, string>  $validationErrors
     * @return array<string, mixed>
     */
    protected function buildIndexViewData(
        Request $request,
        RekapRouteContext $routeContext,
        RekapFilterInput $activeFilter,
        ?array $rekapData,
        array $filterOptions,
        ?array $activePeriodOverride = null,
        ?array $formFiltersOverride = null,
        array $validationErrors = [],
        bool $loadFailed = false,
    ): array {
        $activePeriod = $rekapData !== null
            ? ($activePeriodOverride ?? ['tanggal_mulai' => (string) $activeFilter->tanggalMulai, 'tanggal_akhir' => (string) $activeFilter->tanggalAkhir])
            : null;
        $exportParams = $activeFilter->toFiltersArray();

        return array_merge([
            'filters' => $formFiltersOverride ?? $exportParams,
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $activePeriod !== null
                ? $this->rekapService->formatActivePeriodLabel($activePeriod['tanggal_mulai'], $activePeriod['tanggal_akhir'])
                : null,
            'stats' => $rekapData['stats'] ?? null,
            'laporanList' => $rekapData['laporanList'] ?? null,
            'updatedAtWib' => $rekapData['updatedAtWib'] ?? null,
            'isPimpinan' => $routeContext->isPimpinan,
            'showRouteName' => $routeContext->showRouteName,
            'returnQueryParams' => $rekapData !== null ? $activeFilter->toQueryParams() : [],
            'validationErrors' => $validationErrors,
            'loadFailed' => $loadFailed,
            'retryUrl' => $request->fullUrl(),
        ], $routeContext->exportRoutes($exportParams), $filterOptions);
    }

    protected function renderShowError(
        Request $request,
        RekapRouteContext $routeContext,
        string $backToRekapUrl,
        int $status,
        string $jsonMessage,
        bool $notFound = false,
        bool $loadFailed = false,
    ): JsonResponse|Response {
        if ($request->expectsJson()) {
            return response()->json(['message' => $jsonMessage], $status);
        }

        return response()->view('admin.rekap.show', [
            'laporan' => null,
            'notFound' => $notFound,
            'loadFailed' => $loadFailed,
            'backToRekapUrl' => $backToRekapUrl,
            'isPimpinan' => $routeContext->isPimpinan,
            'retryUrl' => $request->fullUrl(),
        ], $status);
    }

    protected function extractExportFilterInput(Request $request): RekapFilterInput
    {
        $mulai = $request->query('tanggal_mulai');
        $akhir = $request->query('tanggal_akhir');

        return RekapFilterInput::fromRequest(
            $request,
            is_string($mulai) && $this->rekapService->isValidCalendarDate($mulai) ? $mulai : null,
            is_string($akhir) && $this->rekapService->isValidCalendarDate($akhir) ? $akhir : null
        );
    }
}

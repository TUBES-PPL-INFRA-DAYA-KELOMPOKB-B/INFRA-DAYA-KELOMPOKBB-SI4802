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
use App\Support\Rekap\RekapRequestFilters;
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
    private RekapRequestFilters $filters;

    public function __construct(
        protected RekapService $rekapService,
        protected RekapExportService $rekapExportService,
        protected RekapControllerSupport $support,
        protected LaporanRekapTransformer $transformer,
    ) {
        $this->filters = new RekapRequestFilters($rekapService, $support);
    }

    /**
     * Menampilkan antarmuka rekap laporan periodik (PBI-37) dengan filter periode WIB dan pratinjau tabel.
     */
    public function index(Request $request): View|RedirectResponse|JsonResponse|Response
    {
        $routeContext = RekapRouteContext::fromRequest($request);
        [$validationErrors, $periodResult, $page] = $this->filters->validateIndexRequest($request);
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
        $backToRekapUrl = $this->filters->buildBackToRekapUrl($request, $routeContext->indexRouteName);

        if (! ctype_digit($id) || (int) $id <= 0) {
            return $this->renderShowError($request, $routeContext, $backToRekapUrl, 404, 'Laporan tidak ditemukan.');
        }

        try {
            $laporan = $this->rekapService->findLaporanDetail((int) $id);
        } catch (\Throwable $e) {
            Log::error('Gagal memuat detail laporan rekap', ['id' => $id, 'error' => $e->getMessage()]);

            return $this->renderShowError($request, $routeContext, $backToRekapUrl, 500, 'Gagal memuat detail laporan. Silakan coba lagi.');
        }

        if ($laporan === null) {
            return $this->renderShowError($request, $routeContext, $backToRekapUrl, 404, 'Laporan tidak ditemukan.');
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
        $snapshotFilters = \Illuminate\Support\Arr::only($params, [
            'tanggal_mulai', 'tanggal_akhir', 'kategori_id', 'kecamatan_id',
        ]);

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
        $filters = $this->filters->extractExportFilterInput($request)->toFiltersArray();
        $filename = 'rekap-laporan-dsdabm-'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new LaporanRekapExport($filters, $this->rekapService), $filename);
    }

    /**
     * Menghasilkan dokumen laporan resmi dalam format PDF (A4 Landscape).
     */
    public function exportPdf(Request $request): Response
    {
        $filterInput = $this->filters->extractExportFilterInput($request);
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
        $request = $context->request;
        $input = $context->filterInput;
        $previousPeriod = $this->support->resolvePreviousValidPeriod($request, 'rekap_last_valid_period');
        [$rekapData, $filterOptions, $loadFailed] = $this->loadPreviousPeriodFallback($previousPeriod, $input);

        $formFilters = array_merge([
            'tanggal_mulai' => $request->query('tanggal_mulai', $previousPeriod['tanggal_mulai'] ?? ''),
            'tanggal_akhir' => $request->query('tanggal_akhir', $previousPeriod['tanggal_akhir'] ?? ''),
        ], $input->optionalArray());

        $activeFilter = $previousPeriod !== null
            ? $input->withPeriod($previousPeriod['tanggal_mulai'], $previousPeriod['tanggal_akhir'])
            : $input;

        $viewData = $this->buildIndexViewData(
            $request,
            $context->routeContext,
            $activeFilter,
            $rekapData,
            $filterOptions,
            overrides: [
                'activePeriod' => $previousPeriod,
                'filters' => $formFilters,
                'validationErrors' => $context->validationErrors,
                'loadFailed' => $loadFailed,
            ]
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
        $rows = $paginator->getCollection();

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
            'data' => $rows->map(
                fn ($item): array => $this->transformer->toIndexRow($item)
            )->values(),
        ]);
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
            overrides: ['loadFailed' => true]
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
     * @param  array{activePeriod?: ?array, filters?: array, validationErrors?: array, loadFailed?: bool}  $overrides
     * @return array<string, mixed>
     */
    protected function buildIndexViewData(
        Request $request,
        RekapRouteContext $routeContext,
        RekapFilterInput $activeFilter,
        ?array $rekapData,
        array $filterOptions,
        array $overrides = [],
    ): array {
        $activePeriod = $rekapData !== null
            ? ($overrides['activePeriod'] ?? ['tanggal_mulai' => (string) $activeFilter->tanggalMulai, 'tanggal_akhir' => (string) $activeFilter->tanggalAkhir])
            : null;
        $exportParams = $activeFilter->toFiltersArray();

        return array_merge([
            'filters' => $overrides['filters'] ?? $exportParams,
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
            'validationErrors' => $overrides['validationErrors'] ?? [],
            'loadFailed' => $overrides['loadFailed'] ?? false,
            'retryUrl' => $request->fullUrl(),
        ], $routeContext->exportRoutes($exportParams), $filterOptions);
    }

    protected function renderShowError(
        Request $request,
        RekapRouteContext $routeContext,
        string $backToRekapUrl,
        int $status,
        string $jsonMessage,
    ): JsonResponse|Response {
        if ($request->expectsJson()) {
            return response()->json(['message' => $jsonMessage], $status);
        }

        return response()->view('admin.rekap.show', [
            'laporan' => null,
            'notFound' => $status === 404,
            'loadFailed' => $status === 500,
            'backToRekapUrl' => $backToRekapUrl,
            'isPimpinan' => $routeContext->isPimpinan,
            'retryUrl' => $request->fullUrl(),
        ], $status);
    }
}

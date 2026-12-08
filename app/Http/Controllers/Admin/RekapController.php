<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanRekapExport;
use App\Http\Controllers\Controller;
use App\Services\RekapExportService;
use App\Services\RekapService;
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
        protected RekapExportService $rekapExportService
    ) {}

    /**
     * Menampilkan antarmuka rekap laporan periodik (PBI-37) dengan filter periode WIB dan pratinjau tabel.
     */
    public function index(Request $request): View|RedirectResponse|JsonResponse|Response
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $indexRouteName = $isPimpinan ? 'pimpinan.rekap.index' : 'admin.rekap.index';
        $showRouteName = $isPimpinan ? 'pimpinan.rekap.show' : 'admin.rekap.show';

        $optionalFilters = $this->extractOptionalFilters($request);
        $validationErrors = [];

        // 1. Validasi parameter nomor halaman (AC37-15, TC37-27)
        $page = 1;
        if ($request->query->has('page')) {
            $rawPage = $request->query('page');
            if (! is_scalar($rawPage) || ! preg_match('/^[1-9]\d*$/', trim((string) $rawPage))) {
                $validationErrors['page'] = 'Nomor halaman tidak valid. Gunakan angka halaman minimal 1.';
            } else {
                $page = (int) trim((string) $rawPage);
            }
        }

        // 2. Validasi periode tanggal mulai & akhir (AC37-03, AC37-04, AC37-05, TC37-06..TC37-08)
        $hasExplicitPeriod = $request->query->has('tanggal_mulai') || $request->query->has('tanggal_akhir');
        $periodResult = $this->rekapService->validatePeriodInput(
            $request->query('tanggal_mulai'),
            $request->query('tanggal_akhir'),
            $hasExplicitPeriod
        );

        if (! $periodResult['valid']) {
            $validationErrors = array_merge($validationErrors, $periodResult['errors']);
        }

        // 3. Tangani input tidak valid: tolak permintaan tanpa menerapkan periode baru
        if ($validationErrors !== []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => reset($validationErrors),
                    'errors' => collect($validationErrors)->map(fn (string $msg): array => [$msg])->all(),
                ], 422);
            }

            return $this->renderInvalidInputResponse(
                $request,
                $validationErrors,
                $optionalFilters,
                $isPimpinan,
                $indexRouteName,
                $showRouteName
            );
        }

        $activePeriod = [
            'tanggal_mulai' => $periodResult['tanggal_mulai'],
            'tanggal_akhir' => $periodResult['tanggal_akhir'],
        ];

        $filters = array_merge($activePeriod, $optionalFilters);

        // 4. Muat ringkasan dan tabel dalam satu pemuatan konsisten (AC37-20, TC37-22, TC37-23)
        try {
            $rekapData = $this->rekapService->getRekapData($filters, $page, RekapService::PER_PAGE);
            $filterOptions = $this->rekapService->getFilterOptions();
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data rekap laporan periodik', [
                'error' => $e->getMessage(),
                'periode' => $activePeriod,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal memuat data rekap laporan. Silakan coba lagi.',
                ], 500);
            }

            $formInput = $activePeriod + $optionalFilters;
            $resetRoute = route($indexRouteName);

            return response()->view('admin.rekap.index', [
                'filters' => $formInput,
                'activePeriod' => null,
                'activePeriodLabel' => null,
                'stats' => null,
                'laporanList' => null,
                'updatedAtWib' => null,
                'isPimpinan' => $isPimpinan,
                'showRouteName' => $showRouteName,
                'returnQueryParams' => [],
                'exportExcelRoute' => $isPimpinan ? route('pimpinan.rekap.excel', $filters) : route('admin.rekap.excel', $filters),
                'exportPdfRoute' => $isPimpinan ? route('pimpinan.rekap.pdf', $filters) : route('admin.rekap.pdf', $filters),
                'exportDialogRoute' => $isPimpinan ? route('pimpinan.rekap.ekspor') : route('admin.rekap.ekspor'),
                'resetRoute' => $resetRoute,
                'validationErrors' => [],
                'loadFailed' => true,
                'retryUrl' => $request->fullUrl(),
                'kecamatanList' => collect(),
                'kategoriList' => collect(),
            ], 500);
        }

        // 5. Redirect ke halaman terakhir bila halaman melebihi batas (TC37-27)
        if ($rekapData['redirect_to_page'] !== null) {
            $redirectParams = $this->buildQueryParams($activePeriod, $optionalFilters, $rekapData['redirect_to_page']);

            return redirect()->route($indexRouteName, $redirectParams);
        }

        // Simpan periode valid terakhir di sesi agar input invalid berikutnya tidak menghapus tampilan valid sebelumnya
        $request->session()->put('rekap_last_valid_period', $activePeriod);

        if ($request->expectsJson()) {
            return $this->buildIndexJsonResponse(
                $activePeriod,
                $rekapData,
                $page
            );
        }

        $returnQueryParams = $this->buildQueryParams($activePeriod, $optionalFilters, $page);
        $exportExcelRoute = $isPimpinan ? route('pimpinan.rekap.excel', $filters) : route('admin.rekap.excel', $filters);
        $exportPdfRoute = $isPimpinan ? route('pimpinan.rekap.pdf', $filters) : route('admin.rekap.pdf', $filters);
        $exportDialogRoute = $isPimpinan ? route('pimpinan.rekap.ekspor') : route('admin.rekap.ekspor');
        $resetRoute = route($indexRouteName);

        return view('admin.rekap.index', array_merge([
            'filters' => $filters,
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $this->rekapService->formatActivePeriodLabel(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            ),
            'stats' => $rekapData['stats'],
            'laporanList' => $rekapData['laporanList'],
            'updatedAtWib' => $rekapData['updatedAtWib'],
            'isPimpinan' => $isPimpinan,
            'showRouteName' => $showRouteName,
            'returnQueryParams' => $returnQueryParams,
            'exportExcelRoute' => $exportExcelRoute,
            'exportPdfRoute' => $exportPdfRoute,
            'exportDialogRoute' => $exportDialogRoute,
            'resetRoute' => $resetRoute,
            'validationErrors' => [],
            'loadFailed' => false,
            'retryUrl' => $request->fullUrl(),
        ], $filterOptions));
    }

    /**
     * Menampilkan detail laporan dalam mode baca-saja dari halaman rekap (AC37-16, AC37-24).
     */
    public function show(Request $request, string $id): View|JsonResponse|Response
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $indexRouteName = $isPimpinan ? 'pimpinan.rekap.index' : 'admin.rekap.index';
        $backToRekapUrl = $this->buildBackToRekapUrl($request, $indexRouteName);

        if (! ctype_digit($id) || (int) $id <= 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Laporan tidak ditemukan.'], 404);
            }

            return response()->view('admin.rekap.show', [
                'laporan' => null,
                'notFound' => true,
                'loadFailed' => false,
                'backToRekapUrl' => $backToRekapUrl,
                'isPimpinan' => $isPimpinan,
                'retryUrl' => $request->fullUrl(),
            ], 404);
        }

        try {
            $laporan = $this->rekapService->findLaporanDetail((int) $id);
        } catch (\Throwable $e) {
            Log::error('Gagal memuat detail laporan rekap', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Gagal memuat detail laporan. Silakan coba lagi.'], 500);
            }

            return response()->view('admin.rekap.show', [
                'laporan' => null,
                'notFound' => false,
                'loadFailed' => true,
                'backToRekapUrl' => $backToRekapUrl,
                'isPimpinan' => $isPimpinan,
                'retryUrl' => $request->fullUrl(),
            ], 500);
        }

        if ($laporan === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Laporan tidak ditemukan.'], 404);
            }

            return response()->view('admin.rekap.show', [
                'laporan' => null,
                'notFound' => true,
                'loadFailed' => false,
                'backToRekapUrl' => $backToRekapUrl,
                'isPimpinan' => $isPimpinan,
                'retryUrl' => $request->fullUrl(),
            ], 404);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'id' => $laporan->id,
                    'nomor_tiket' => $laporan->nomor_tiket,
                    'judul' => $laporan->judul,
                    'deskripsi_kondisi' => $laporan->deskripsi_kondisi,
                    'status' => $laporan->status,
                    'prioritas' => $laporan->prioritas,
                    'kategori' => $laporan->kategori?->nama_kategori ?? 'Data kategori tidak tersedia',
                    'kelurahan' => $laporan->kelurahan?->nama_kelurahan ?? 'Data wilayah tidak tersedia',
                    'kecamatan' => $laporan->kelurahan?->kecamatan?->nama_kecamatan ?? 'Data wilayah tidak tersedia',
                    'latitude' => $laporan->latitude,
                    'longitude' => $laporan->longitude,
                    'alasan_penolakan' => $laporan->alasan_penolakan,
                    'catatan_perbaikan' => $laporan->catatan_perbaikan,
                    'created_at_wib' => $laporan->created_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String(),
                    'updated_at_wib' => $laporan->updated_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String(),
                    'selesai_at_wib' => $laporan->selesai_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String(),
                    'riwayat_status' => $laporan->riwayatStatus->map(fn ($item) => [
                        'status' => $item->status,
                        'keterangan' => $item->keterangan,
                        'aktor_nama' => $item->user?->name ?? 'Sistem',
                        'aktor_role' => $item->user?->role,
                        'created_at_wib' => $item->created_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String(),
                    ])->values(),
                ],
            ]);
        }

        return view('admin.rekap.show', [
            'laporan' => $laporan,
            'notFound' => false,
            'loadFailed' => false,
            'backToRekapUrl' => $backToRekapUrl,
            'isPimpinan' => $isPimpinan,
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
            return response()->json([
                'message' => reset($validation['errors']),
                'errors' => collect($validation['errors'])->map(fn (string $msg): array => [$msg])->all(),
            ], 422);
        }

        $params = $validation['params'];

        try {
            $snapshot = $this->rekapService->getExportSnapshot([
                'tanggal_mulai' => $params['tanggal_mulai'],
                'tanggal_akhir' => $params['tanggal_akhir'],
                'kategori_id' => $params['kategori_id'],
                'kecamatan_id' => $params['kecamatan_id'],
            ]);

            $document = $this->rekapExportService->generateDocument($snapshot, (string) $params['format']);
        } catch (\Throwable $e) {
            Log::error('Gagal mengekspor dokumen rekap laporan periodik', [
                'error' => $e->getMessage(),
                'params' => $params,
            ]);

            return response()->json([
                'message' => 'Gagal menghasilkan dokumen ekspor. Silakan coba lagi.',
            ], 500);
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
        $filters = $this->extractExportFilters($request);
        $timestamp = now()->format('Ymd_His');
        $filename = "rekap-laporan-dsdabm-{$timestamp}.xlsx";

        return Excel::download(new LaporanRekapExport($filters, $this->rekapService), $filename);
    }

    /**
     * Menghasilkan dokumen laporan resmi dalam format PDF (A4 Landscape).
     */
    public function exportPdf(Request $request): Response
    {
        $filters = $this->extractExportFilters($request);
        $laporanList = $this->rekapService->getCollection($filters);
        $stats = $this->rekapService->getSummaryStats($filters);

        $filterLabels = $this->resolveFilterLabels($filters);
        $tanggalCetak = CarbonImmutable::now(RekapService::WIB_TIMEZONE)->locale('id')->translatedFormat('d F Y');
        $timestamp = now()->format('Ymd_His');
        $filename = "rekap-laporan-dsdabm-{$timestamp}.pdf";

        $pdf = Pdf::loadView('admin.rekap.pdf', compact('laporanList', 'stats', 'filters', 'filterLabels', 'tanggalCetak'))
            ->setPaper('a4', 'landscape');

        if ($request->query('download') === '1') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Merender halaman rekap dengan HTTP 422 saat input periode atau nomor halaman tidak valid.
     *
     * @param  array<string, string>  $validationErrors
     * @param  array<string, mixed>  $optionalFilters
     */
    protected function renderInvalidInputResponse(
        Request $request,
        array $validationErrors,
        array $optionalFilters,
        bool $isPimpinan,
        string $indexRouteName,
        string $showRouteName
    ): Response {
        $previousPeriod = $this->resolvePreviousValidPeriod($request);
        $stats = null;
        $laporanList = null;
        $updatedAtWib = null;
        $activePeriod = null;
        $activePeriodLabel = null;
        $returnQueryParams = [];
        $loadFailed = false;

        try {
            $filterOptions = $this->rekapService->getFilterOptions();

            if ($previousPeriod !== null) {
                $prevFilters = array_merge($previousPeriod, $optionalFilters);
                $rekapData = $this->rekapService->getRekapData($prevFilters, 1, RekapService::PER_PAGE);
                $stats = $rekapData['stats'];
                $laporanList = $rekapData['laporanList'];
                $updatedAtWib = $rekapData['updatedAtWib'];
                $activePeriod = $previousPeriod;
                $activePeriodLabel = $this->rekapService->formatActivePeriodLabel(
                    $previousPeriod['tanggal_mulai'],
                    $previousPeriod['tanggal_akhir']
                );
                $returnQueryParams = $this->buildQueryParams($previousPeriod, $optionalFilters, 1);
            }
        } catch (\Throwable $e) {
            Log::error('Gagal memuat periode valid sebelumnya saat input invalid', [
                'error' => $e->getMessage(),
            ]);
            $filterOptions = [
                'kecamatanList' => collect(),
                'kategoriList' => collect(),
            ];
            $loadFailed = true;
        }

        $formInput = array_merge([
            'tanggal_mulai' => $request->query('tanggal_mulai', $previousPeriod['tanggal_mulai'] ?? ''),
            'tanggal_akhir' => $request->query('tanggal_akhir', $previousPeriod['tanggal_akhir'] ?? ''),
        ], $optionalFilters);

        $exportParams = array_merge($previousPeriod ?? [], $optionalFilters);

        return response()->view('admin.rekap.index', array_merge([
            'filters' => $formInput,
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => $activePeriodLabel,
            'stats' => $stats,
            'laporanList' => $laporanList,
            'updatedAtWib' => $updatedAtWib,
            'isPimpinan' => $isPimpinan,
            'showRouteName' => $showRouteName,
            'returnQueryParams' => $returnQueryParams,
            'exportExcelRoute' => $isPimpinan ? route('pimpinan.rekap.excel', $exportParams) : route('admin.rekap.excel', $exportParams),
            'exportPdfRoute' => $isPimpinan ? route('pimpinan.rekap.pdf', $exportParams) : route('admin.rekap.pdf', $exportParams),
            'exportDialogRoute' => $isPimpinan ? route('pimpinan.rekap.ekspor') : route('admin.rekap.ekspor'),
            'resetRoute' => route($indexRouteName),
            'validationErrors' => $validationErrors,
            'loadFailed' => $loadFailed,
            'retryUrl' => $request->fullUrl(),
        ], $filterOptions), 422);
    }

    /**
     * Mengambil periode valid sebelumnya dari hidden field atau sesi (jika valid).
     *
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

        $sessionPeriod = $request->session()->get('rekap_last_valid_period');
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
     * Membentuk respons JSON yang aman tanpa kata sandi, hash, atau informasi akun sensitif (AC37-24).
     *
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @param  array<string, mixed>  $rekapData
     */
    protected function buildIndexJsonResponse(array $activePeriod, array $rekapData, int $page): JsonResponse
    {
        $paginator = $rekapData['laporanList'];

        return response()->json([
            'periode' => [
                'tanggal_mulai' => $activePeriod['tanggal_mulai'],
                'tanggal_akhir' => $activePeriod['tanggal_akhir'],
                'label' => $this->rekapService->formatActivePeriodLabel(
                    $activePeriod['tanggal_mulai'],
                    $activePeriod['tanggal_akhir']
                ),
                'dasar_tanggal' => 'created_at',
                'waktu_pembaruan_wib' => $rekapData['updatedAtWib']->format('Y-m-d H:i:s').' WIB',
            ],
            'ringkasan' => [
                'total' => $rekapData['stats']['total'],
                'menunggu_verifikasi' => $rekapData['stats']['menunggu'],
                'diproses' => $rekapData['stats']['diproses'],
                'selesai' => $rekapData['stats']['selesai'],
                'ditolak' => $rekapData['stats']['ditolak'],
                'persentase_penyelesaian' => $rekapData['stats']['persentase_penyelesaian'],
                'persentase_label' => $rekapData['stats']['persentase_label'],
            ],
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
                    'kategori' => $item->kategori?->nama_kategori ?? 'Data kategori tidak tersedia',
                    'kelurahan' => $namaKelurahan,
                    'kecamatan' => $namaKecamatan,
                    'wilayah' => $wilayah,
                    'status' => $item->status,
                    'prioritas' => $item->prioritas,
                    'created_at' => $item->created_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String(),
                ];
            })->values(),
        ]);
    }

    /**
     * Ekstraksi filter tambahan opsional yang kompatibel dengan ekspor Excel/PDF.
     *
     * @return array<string, mixed>
     */
    protected function extractOptionalFilters(Request $request): array
    {
        $status = $request->query('status');
        $validStatus = is_string($status) && in_array($status, RekapService::VALID_STATUSES, true)
            ? $status
            : null;

        return [
            'kecamatan_id' => $request->query('kecamatan_id') ? (int) $request->query('kecamatan_id') : null,
            'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
            'status' => $validStatus,
            'prioritas' => $request->query('prioritas') ?: null,
            'search' => $request->query('search') ? trim((string) $request->query('search')) : null,
        ];
    }

    /**
     * Ekstraksi filter untuk ekspor Excel/PDF.
     *
     * @return array<string, mixed>
     */
    protected function extractExportFilters(Request $request): array
    {
        $mulai = $request->query('tanggal_mulai');
        $akhir = $request->query('tanggal_akhir');

        return array_merge([
            'tanggal_mulai' => is_string($mulai) && $this->rekapService->isValidCalendarDate($mulai) ? $mulai : null,
            'tanggal_akhir' => is_string($akhir) && $this->rekapService->isValidCalendarDate($akhir) ? $akhir : null,
        ], $this->extractOptionalFilters($request));
    }

    /**
     * Membentuk parameter query bersih untuk mempertahankan periode dan halaman aktif.
     *
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @param  array<string, mixed>  $optionalFilters
     * @return array<string, mixed>
     */
    protected function buildQueryParams(array $activePeriod, array $optionalFilters, int $page): array
    {
        $params = [
            'tanggal_mulai' => $activePeriod['tanggal_mulai'],
            'tanggal_akhir' => $activePeriod['tanggal_akhir'],
        ];

        foreach ($optionalFilters as $key => $value) {
            if ($value !== null && $value !== '') {
                $params[$key] = $value;
            }
        }

        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    /**
     * Membangun URL Kembali ke Rekap yang mempertahankan periode, filter, dan halaman asal.
     */
    protected function buildBackToRekapUrl(Request $request, string $indexRouteName): string
    {
        $params = [];

        $mulai = $request->query('tanggal_mulai');
        $akhir = $request->query('tanggal_akhir');
        if (is_string($mulai) && is_string($akhir)) {
            $check = $this->rekapService->validatePeriodInput($mulai, $akhir, true);
            if ($check['valid']) {
                $params['tanggal_mulai'] = $check['tanggal_mulai'];
                $params['tanggal_akhir'] = $check['tanggal_akhir'];
            }
        }

        foreach ($this->extractOptionalFilters($request) as $key => $value) {
            if ($value !== null && $value !== '') {
                $params[$key] = $value;
            }
        }

        $rawPage = $request->query('page');
        if (is_scalar($rawPage) && preg_match('/^[1-9]\d*$/', trim((string) $rawPage)) && (int) $rawPage > 1) {
            $params['page'] = (int) $rawPage;
        }

        return route($indexRouteName, $params);
    }

    /**
     * Menerjemahkan id filter ke nama teks yang ramah dicetak pada kop PDF.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    protected function resolveFilterLabels(array $filters): array
    {
        $options = $this->rekapService->getFilterOptions();

        $namaKecamatan = 'Semua Kecamatan';
        if (! empty($filters['kecamatan_id'])) {
            $kec = $options['kecamatanList']->firstWhere('id', $filters['kecamatan_id']);
            if ($kec) {
                $namaKecamatan = $kec->nama_kecamatan;
            }
        }

        $namaKategori = 'Semua Kategori';
        if (! empty($filters['kategori_id'])) {
            $kat = $options['kategoriList']->firstWhere('id', $filters['kategori_id']);
            if ($kat) {
                $namaKategori = $kat->nama_kategori;
            }
        }

        $periode = 'Seluruh Periode';
        if (! empty($filters['tanggal_mulai']) && ! empty($filters['tanggal_akhir'])) {
            $periode = "{$filters['tanggal_mulai']} s.d. {$filters['tanggal_akhir']}";
        } elseif (! empty($filters['tanggal_mulai'])) {
            $periode = "Mulai {$filters['tanggal_mulai']}";
        } elseif (! empty($filters['tanggal_akhir'])) {
            $periode = "Hingga {$filters['tanggal_akhir']}";
        }

        return [
            'periode' => $periode,
            'kecamatan' => $namaKecamatan,
            'kategori' => $namaKategori,
            'status' => $filters['status'] ? ucfirst(str_replace('_', ' ', $filters['status'])) : 'Semua Status',
            'prioritas' => $filters['prioritas'] ? ucfirst($filters['prioritas']) : 'Semua Prioritas',
        ];
    }
}

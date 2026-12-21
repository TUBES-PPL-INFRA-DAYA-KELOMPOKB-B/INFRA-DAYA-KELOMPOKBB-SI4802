<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RekapKategoriService;
use App\Services\RekapService;
use App\Support\Rekap\RekapKategoriContext;
use App\Support\Rekap\RekapKategoriPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RekapKategoriController extends Controller
{
    protected RekapKategoriService $rekapKategoriService;

    protected RekapKategoriPresenter $presenter;

    public function __construct(
        RekapKategoriService $rekapKategoriService,
        RekapKategoriPresenter $presenter
    ) {
        $this->rekapKategoriService = $rekapKategoriService;
        $this->presenter = $presenter;
    }

    /**
     * Menampilkan halaman Rekapitulasi per Kategori (PBI-39) dengan tabel dan grafik konsisten.
     */
    // Berfungsi untuk menampilkan halaman utama Rekapitulasi per Kategori (tabel & grafik) sesuai filter periode (PBI-12 / PBI-39)
    public function index(Request $request): View|JsonResponse|Response
    {
        $ctx = RekapKategoriContext::fromRequest($request);
        $periodResult = $this->presenter->validatePeriod($request);

        if (! $periodResult['valid']) {
            return $this->presenter->invalidPeriod($request, $ctx, [
                'errors' => $periodResult['errors'],
                'service' => $this->rekapKategoriService,
            ]);
        }

        $activePeriod = $this->presenter->extractPeriodPair($periodResult);

        try {
            $summaryData = $this->rekapKategoriService->getCategorySummaryData(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            );
        } catch (\Throwable $e) {
            Log::error('Gagal memuat rekapitulasi per kategori', ['error' => $e->getMessage(), 'periode' => $activePeriod]);

            return $this->presenter->indexFailure($request, $ctx, $activePeriod);
        }

        return $this->presenter->indexSuccess($request, $ctx, [
            'activePeriod' => $activePeriod,
            'summaryData' => $summaryData,
        ]);
    }

    /**
     * Menampilkan rincian laporan dalam satu kategori pada periode aktif (PBI-39).
     */
    // Berfungsi untuk menampilkan halaman rincian daftar laporan dalam satu kategori pada periode aktif (PBI-12 / PBI-39)
    public function show(Request $request, string $kategori): View|RedirectResponse|JsonResponse|Response
    {
        $ctx = RekapKategoriContext::fromRequest($request);
        $periodResult = $this->presenter->validatePeriod($request);
        $backUrl = $ctx->backToSummaryUrl($periodResult['valid'] ? $this->presenter->extractPeriodPair($periodResult) : null);

        $resolvedCategory = $this->rekapKategoriService->resolveCategoryParameter($kategori);
        if (! $resolvedCategory['valid']) {
            return $this->presenter->showError($request, $ctx, [
                'status' => 404,
                'message' => 'Kategori tidak ditemukan.',
                'backUrl' => $backUrl,
                'overrides' => ['notFound' => true],
            ]);
        }

        $showInput = $this->presenter->validateShowRequest($request, $periodResult);
        if ($showInput['errors'] !== []) {
            return $this->presenter->showError($request, $ctx, [
                'status' => 422,
                'errors' => $showInput['errors'],
                'backUrl' => $ctx->resetRoute,
                'overrides' => ['kategoriMeta' => $resolvedCategory, 'validationErrors' => $showInput['errors']],
            ]);
        }

        return $this->loadAndRenderShow($request, $ctx, [
            'kategori' => $kategori,
            'resolvedCategory' => $resolvedCategory,
            'activePeriod' => $this->presenter->extractPeriodPair($periodResult),
            'page' => $showInput['page'],
            'backUrl' => $backUrl,
        ]);
    }

    /**
     * Memuat rincian laporan kategori dan mengembalikan respons halaman/JSON/redirect.
     *
     * @param  array<string, mixed>  $params
     */
    protected function loadAndRenderShow(Request $request, RekapKategoriContext $ctx, array $params): View|RedirectResponse|JsonResponse|Response
    {
        $activePeriod = $params['activePeriod'];
        $resolvedCategory = $params['resolvedCategory'];

        try {
            $detailData = $this->rekapKategoriService->getCategoryDetailData(
                $resolvedCategory,
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir'],
                $params['page'],
                RekapService::PER_PAGE
            );
        } catch (\Throwable $e) {
            Log::error('Gagal memuat rincian laporan kategori', ['kategori' => $params['kategori'], 'error' => $e->getMessage()]);

            return $this->presenter->showError($request, $ctx, [
                'status' => 500,
                'message' => 'Gagal memuat rincian laporan kategori. Silakan coba lagi.',
                'backUrl' => $params['backUrl'],
                'overrides' => ['kategoriMeta' => $resolvedCategory, 'loadFailed' => true],
            ]);
        }

        if ($detailData['redirect_to_page'] !== null) {
            return $this->presenter->showRedirectPage($ctx, [
                'resolvedCategory' => $resolvedCategory,
                'activePeriod' => $activePeriod,
                'targetPage' => $detailData['redirect_to_page'],
            ]);
        }

        return $this->presenter->showSuccess($request, $ctx, [
            'resolvedCategory' => $resolvedCategory,
            'activePeriod' => $activePeriod,
            'detailData' => $detailData,
            'backUrl' => $params['backUrl'],
        ]);
    }
}

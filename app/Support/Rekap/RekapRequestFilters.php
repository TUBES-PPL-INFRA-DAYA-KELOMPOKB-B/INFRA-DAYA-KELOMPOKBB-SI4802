<?php

namespace App\Support\Rekap;

use App\Services\RekapService;
use Illuminate\Http\Request;

final class RekapRequestFilters
{
    public function __construct(
        private RekapService $rekapService,
        private RekapControllerSupport $support,
    ) {}

    /**
     * Membangun URL Kembali ke Rekap yang mempertahankan periode, filter, dan halaman asal.
     */
    public function buildBackToRekapUrl(Request $request, string $indexRouteName): string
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
    public function validateIndexRequest(Request $request): array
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

    public function extractExportFilterInput(Request $request): RekapFilterInput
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

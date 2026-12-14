<?php

namespace App\Support\Rekap;

use Illuminate\Http\Request;

/**
 * Konteks rute admin/pimpinan untuk fitur Rekap Laporan Periodik.
 */
final readonly class RekapRouteContext
{
    public function __construct(
        public bool $isPimpinan,
        public string $indexRouteName,
        public string $showRouteName,
        public string $excelRouteName,
        public string $pdfRouteName,
        public string $eksporRouteName,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $prefix = $isPimpinan ? 'pimpinan.rekap.' : 'admin.rekap.';

        return new self(
            isPimpinan: $isPimpinan,
            indexRouteName: $prefix.'index',
            showRouteName: $prefix.'show',
            excelRouteName: $prefix.'excel',
            pdfRouteName: $prefix.'pdf',
            eksporRouteName: $prefix.'ekspor',
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    public function exportRoutes(array $filters): array
    {
        return [
            'exportExcelRoute' => route($this->excelRouteName, $filters),
            'exportPdfRoute' => route($this->pdfRouteName, $filters),
            'exportDialogRoute' => route($this->eksporRouteName),
            'resetRoute' => route($this->indexRouteName),
        ];
    }
}

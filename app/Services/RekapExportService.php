<?php

namespace App\Services;

use App\Exports\Pbi38RekapWorkbookExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use RuntimeException;

class RekapExportService
{
    public function __construct(
        protected RekapService $rekapService
    ) {}

    /**
     * Direktori privat sementara yang tidak terekspos melalui URL publik (AC38-24, TC38-32).
     */
    public function getPrivateTempDirectory(): string
    {
        return storage_path('app/private/rekap-exports');
    }

    /**
     * Menghasilkan dokumen PDF atau XLSX menggunakan berkas sementara privat
     * dan membersihkannya setelah proses selesai maupun gagal.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{bytes: string, filename: string, content_type: string}
     */
    public function generateDocument(array $snapshot, string $format): array
    {
        $normalizedFormat = strtolower(trim($format));
        if (! in_array($normalizedFormat, RekapService::EXPORT_FORMATS, true)) {
            throw new RuntimeException('Format ekspor tidak didukung.');
        }

        $tempDir = $this->getPrivateTempDirectory();
        if (! is_dir($tempDir) && ! @mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            throw new RuntimeException('Gagal menyiapkan direktori sementara privat.');
        }

        $tempPath = $tempDir.DIRECTORY_SEPARATOR.Str::uuid()->toString().".{$normalizedFormat}";
        $filename = $this->rekapService->buildExportFilename(
            $normalizedFormat,
            $snapshot['meta']['exported_at_wib'] ?? null
        );

        try {
            if ($normalizedFormat === 'pdf') {
                $content = $this->renderPdfBytes($snapshot);
                $contentType = 'application/pdf';
            } else {
                $content = $this->renderXlsxBytes($snapshot);
                $contentType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            }

            if (@file_put_contents($tempPath, $content) === false || ! is_file($tempPath)) {
                throw new RuntimeException('Gagal menulis berkas sementara ekspor.');
            }

            $verifiedBytes = @file_get_contents($tempPath);
            if ($verifiedBytes === false || $verifiedBytes === '') {
                throw new RuntimeException('Berkas sementara ekspor kosong atau tidak dapat dibaca.');
            }

            return [
                'bytes' => $verifiedBytes,
                'filename' => $filename,
                'content_type' => $contentType,
            ];
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    protected function renderPdfBytes(array $snapshot): string
    {
        $pdf = Pdf::loadView('admin.rekap.ekspor-pdf', [
            'laporanList' => $snapshot['laporanList'],
            'stats' => $snapshot['stats'],
            'meta' => $snapshot['meta'],
        ])->setPaper('a4', 'landscape');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        // Tambahkan footer & nomor halaman pada setiap halaman tanpa mengaktifkan eval PHP (AC38-14)
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $pageHeight = $canvas->get_height();
        $pageWidth = $canvas->get_width();
        $y = $pageHeight - 26;

        $canvas->page_text(34, $y, 'INFRA-DAYA • Rekap Laporan Periodik (WIB)', $font, 7, [0.39, 0.45, 0.55]);
        $canvas->page_text($pageWidth - 115, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, [0.28, 0.33, 0.41]);

        $output = $dompdf->output();
        if (! is_string($output) || $output === '' || ! str_starts_with($output, '%PDF-')) {
            throw new RuntimeException('Generator PDF gagal menghasilkan dokumen yang valid.');
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    protected function renderXlsxBytes(array $snapshot): string
    {
        $previousBinder = Cell::getValueBinder();

        try {
            $output = Excel::raw(new Pbi38RekapWorkbookExport($snapshot), ExcelFormat::XLSX);
        } finally {
            Cell::setValueBinder($previousBinder ?? new DefaultValueBinder);
        }

        if (! is_string($output) || $output === '' || ! str_starts_with($output, 'PK')) {
            throw new RuntimeException('Generator Excel gagal menghasilkan dokumen XLSX yang valid.');
        }

        return $output;
    }
}

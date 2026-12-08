<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RingkasanSheet implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function __construct(
        protected array $snapshot
    ) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    /**
     * @return array<int, array<int, int|float|string>>
     */
    public function array(): array
    {
        $stats = $this->snapshot['stats'];
        $meta = $this->snapshot['meta'];

        $rows = [
            ['REKAP LAPORAN PERIODIK - INFRA-DAYA DSDABM KOTA BANDUNG', ''],
            ['', ''],
            ['INFORMASI FILTER & WAKTU EKSPOR', 'Nilai'],
            ['Periode Aktif (WIB)', (string) $meta['periode_label']],
            ['Kategori Infrastruktur', (string) $meta['kategori_label']],
            ['Kecamatan', (string) $meta['kecamatan_label']],
            ['Dasar Tanggal', (string) $meta['dasar_tanggal']],
            ['Dasar Status', (string) $meta['dasar_status']],
            ['Waktu Ekspor (WIB)', (string) $meta['exported_at_label']],
            ['', ''],
            ['RINGKASAN STATUS LAPORAN', 'Jumlah'],
            ['Total Laporan', (int) $stats['total']],
            ['Menunggu Verifikasi', (int) $stats['menunggu']],
            ['Diproses', (int) $stats['diproses']],
            ['Selesai', (int) $stats['selesai']],
            ['Ditolak', (int) $stats['ditolak']],
            ['Persentase Penyelesaian', (string) $stats['persentase_label']],
            [
                'Persentase Penyelesaian (Numerik %)',
                $stats['total'] === 0 ? '—' : (float) $stats['persentase_penyelesaian'],
            ],
        ];

        if ((int) $stats['total'] === 0) {
            $rows[] = ['Keterangan', 'Tidak ada laporan sesuai filter'];
        }

        return $rows;
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);

            return true;
        }

        $cell->setValueExplicit((string) ($value ?? ''), DataType::TYPE_STRING);

        return true;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->mergeCells('A1:B1');
        $sheet->getStyle('A1:B1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F3A5F'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        foreach (['A3:B3', 'A11:B11'] as $headerRange) {
            $sheet->getStyle($headerRange)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0E7C86'],
                ],
            ]);
        }

        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle("A3:B9")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getStyle("A11:B{$highestRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getStyle("B12:B{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A12:A18')->getFont()->setBold(true);

        return [];
    }
}

<?php

namespace App\Exports\Sheets;

use App\Services\RekapService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DataLaporanSheet implements FromArray, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function __construct(
        protected array $snapshot
    ) {}

    public function title(): string
    {
        return 'Data Laporan';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Nomor Tiket',
            'Tanggal Laporan (WIB)',
            'Judul Laporan',
            'Kategori',
            'Kelurahan',
            'Kecamatan',
            'Status Terbaru',
        ];
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    public function array(): array
    {
        $laporanList = $this->snapshot['laporanList'];
        if ($laporanList->isEmpty()) {
            return [
                ['Tidak ada laporan sesuai filter', '', '', '', '', '', '', ''],
            ];
        }

        $rekapService = app(RekapService::class);
        $rows = [];
        $no = 0;

        foreach ($laporanList as $item) {
            $no++;
            $createdWib = $item->created_at?->copy()->setTimezone(RekapService::WIB_TIMEZONE);
            $namaKelurahan = $item->kelurahan?->nama_kelurahan;
            $namaKecamatan = $item->kelurahan?->kecamatan?->nama_kecamatan;

            $rows[] = [
                $no,
                (string) $item->nomor_tiket,
                $createdWib ? $createdWib->format('d/m/Y H:i:s').' WIB' : '-',
                (string) $item->judul,
                (string) ($item->kategori?->nama_kategori ?? 'Data kategori tidak tersedia'),
                (string) ($namaKelurahan ?? 'Data wilayah tidak tersedia'),
                (string) ($namaKecamatan ?? 'Data wilayah tidak tersedia'),
                $rekapService->mapStatusLabel($item->status),
            ];
        }

        return $rows;
    }

    /**
     * Memastikan seluruh teks pengguna & nomor tiket disimpan sebagai string (bukan formula/numerik) (AC38-16, AC38-19).
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if ($cell->getColumn() === 'A' && $cell->getRow() > 1 && is_int($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);

            return true;
        }

        $cell->setValueExplicit((string) ($value ?? ''), DataType::TYPE_STRING);

        return true;
    }

    /**
     * @return array<string, int|float>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 7,
            'B' => 24,
            'C' => 23,
            'D' => 48,
            'E' => 24,
            'F' => 24,
            'G' => 24,
            'H' => 22,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestRow();

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F3A5F'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        if ($this->snapshot['laporanList']->isEmpty()) {
            $sheet->mergeCells('A2:H2');
            $sheet->getStyle('A2:H2')->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '475569']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            return [];
        }

        if ($highestRow > 1) {
            $sheet->getStyle("A1:H{$highestRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_TOP,
                    'wrapText' => true,
                ],
            ]);
            $sheet->getStyle("A2:C{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H2:H{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}

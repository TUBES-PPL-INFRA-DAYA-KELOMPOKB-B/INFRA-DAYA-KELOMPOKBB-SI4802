<?php

namespace App\Exports;

use App\Models\LaporanKerusakan;
use App\Services\RekapService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanRekapExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    private const HEADER_STYLE = [
        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F3A5F']],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
            'wrapText' => true,
        ],
    ];

    protected array $filters;

    protected RekapService $rekapService;

    protected int $rowNumber = 0;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(array $filters = [], ?RekapService $rekapService = null)
    {
        $this->filters = $filters;
        $this->rekapService = $rekapService ?? app(RekapService::class);
    }

    /**
     * @return Collection<int, LaporanKerusakan>
     */
    public function collection(): Collection
    {
        return $this->rekapService->getCollection($this->filters);
    }

    /**
     * Judul sheet pada file Excel.
     */
    public function title(): string
    {
        return 'Rekap Laporan Infrastruktur';
    }

    /**
     * Baris heading kolom Excel.
     *
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Nomor Tiket',
            'Tanggal Lapor',
            'Nama Pelapor',
            'Kontak Pelapor',
            'Kategori Infrastruktur',
            'Judul Laporan',
            'Kelurahan',
            'Kecamatan',
            'Koordinat',
            'Status',
            'Prioritas',
            'Petugas Lapangan',
            'Tanggal Selesai',
            'Rating Kepuasan',
            'Ulasan Warga',
        ];
    }

    /**
     * Transformasi setiap baris model LaporanKerusakan ke data kolom Excel.
     *
     * @param  LaporanKerusakan  $laporan
     * @return array<int, mixed>
     */
    public function map($laporan): array
    {
        return [
            ++$this->rowNumber,
            $laporan->nomor_tiket,
            $laporan->created_at?->format('d/m/Y H:i') ?? '-',
            ...$this->kolomPelapor($laporan),
            $laporan->kategori?->nama_kategori ?? '-',
            $laporan->judul,
            ...$this->kolomLokasi($laporan),
            ...$this->kolomPenanganan($laporan),
        ];
    }

    private function kolomPelapor(LaporanKerusakan $laporan): array
    {
        $warga = $laporan->warga;

        return [
            $warga?->name ?? 'Anonim',
            $warga?->phone ?? $warga?->email ?? '-',
        ];
    }

    private function kolomLokasi(LaporanKerusakan $laporan): array
    {
        $wilayah = $laporan->kelurahan;

        return [
            $wilayah?->nama_kelurahan ?? '-',
            $wilayah?->kecamatan?->nama_kecamatan ?? '-',
            $this->koordinat($laporan),
        ];
    }

    private function kolomPenanganan(LaporanKerusakan $laporan): array
    {
        $feedback = $laporan->umpanBalik;
        $petugas = $laporan->disposisi?->petugas;
        $prioritas = $laporan->prioritas;

        return [
            RekapService::STATUS_LABELS[$laporan->status] ?? ucfirst($laporan->status),
            $prioritas ? ucfirst($prioritas) : '-',
            $petugas?->name ?? '-',
            $laporan->selesai_at?->format('d/m/Y H:i') ?? '-',
            $feedback ? "{$feedback->rating} / 5" : '-',
            $feedback?->komentar ?? '-',
        ];
    }

    private function koordinat(LaporanKerusakan $laporan): string
    {
        return ($laporan->latitude && $laporan->longitude)
            ? "{$laporan->latitude}, {$laporan->longitude}"
            : '-';
    }

    public function styles(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();

        $sheet->getStyle("A1:{$highestColumn}1")->applyFromArray(self::HEADER_STYLE);
        $sheet->getRowDimension(1)->setRowHeight(32);

        if ($highestRow > 1) {
            $style = $sheet->getStyle("A1:{$highestColumn}{$highestRow}");
            $style->applyFromArray(['borders' => ['allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => 'CBD5E1'],
            ]]]);
            foreach (['A2:C', 'J2:L', 'N2:O'] as $range) {
                $sheet->getStyle($range.$highestRow)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        return [];
    }
}

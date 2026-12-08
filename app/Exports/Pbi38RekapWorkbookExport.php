<?php

namespace App\Exports;

use App\Exports\Sheets\DataLaporanSheet;
use App\Exports\Sheets\RingkasanSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class Pbi38RekapWorkbookExport implements WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function __construct(
        protected array $snapshot
    ) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new RingkasanSheet($this->snapshot),
            new DataLaporanSheet($this->snapshot),
        ];
    }
}

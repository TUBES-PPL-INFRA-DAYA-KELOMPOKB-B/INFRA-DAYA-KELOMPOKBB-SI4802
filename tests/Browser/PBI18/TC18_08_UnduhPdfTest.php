<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-08 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Unduh Pdf.
 * Input: Unduh PDF dan konsistensi nomor (fixture unik per TC).
 * Expected Output: Respons unduhan PDF valid dengan nama sesuai surat dan teks terbaca.
 */
class TC18_08_UnduhPdfTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_08_unduh_pdf(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $detail = $url.'/'.$d->id;
            $b->visit($detail)->assertSourceHas($detail.'/pdf');
            $this->pdf()->assertDownload('surat-tugas-'.$no.'.pdf');
            $this->assertStringContainsString($no,$this->pdfText());
        };
    }
}

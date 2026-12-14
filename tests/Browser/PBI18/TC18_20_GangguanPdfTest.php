<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-20 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Gangguan Pdf.
 * Input: Gangguan PDF dan coba lagi (fixture unik per TC).
 * Expected Output: Generator gagal dengan pesan aman dan tanpa lampiran rusak.
 */
class TC18_20_GangguanPdfTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_20_gangguan_pdf(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $b->visit($list)->assertSee($no);
            $response = $this->pdfFault();
            $this->assertFalse($response->headers->has('Content-Disposition'));
            $response->assertDontSee('Simulasi PDF gagal');
            if ($response->isRedirection()) {
                $response->assertSessionHas('error');
            } else {
                $this->assertGreaterThanOrEqual(400,$response->status());
                $this->assertMatchesRegularExpression('/gagal|coba lagi/i',strip_tags($response->getContent()));
            }
        };
    }
}

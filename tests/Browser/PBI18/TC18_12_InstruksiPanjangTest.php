<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-12 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Instruksi Panjang.
 * Input: Instruksi beberapa halaman (fixture unik per TC).
 * Expected Output: PDF beberapa halaman memuat penanda instruksi dari awal hingga akhir.
 */
class TC18_12_InstruksiPanjangTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_12_instruksi_panjang(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $detail = $url.'/'.$d->id;
            $parts = array_map(fn ($i) => sprintf('Blok%03d', $i),range(1,150));
            $d->update(['catatan_instruksi'=>implode("\n",$parts)]);
            $b->visit($detail)->assertSee('Blok150');
            $text = $this->pdfText();
            $this->assertGreaterThan(1,count(array_filter(explode("\f",$text),'trim')));
            foreach (range(1,150) as $i) {
                $this->assertStringContainsString(sprintf('Blok%03d',$i),$text);
            }
        };
    }
}

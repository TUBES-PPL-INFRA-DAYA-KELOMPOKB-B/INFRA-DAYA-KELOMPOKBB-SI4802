<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-22 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Teks Aman.
 * Input: Keamanan teks instruksi (fixture unik per TC).
 * Expected Output: Markup instruksi tampil sebagai teks tanpa membuat elemen HTML baru.
 */
class TC18_22_TeksAmanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_22_teks_aman(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $detail = $url.'/'.$d->id;
            $marker = '<b id="uji-markup">Catatan Aman</b>';
            $d->update(['catatan_instruksi'=>$marker]);
            $b->visit($detail)->assertMissing('#uji-markup')->assertSee($marker);
            $this->actingAs($this->admin)->get($detail.'/cetak')->assertOk()->assertSee($marker)->assertDontSee($marker,false);
            $this->assertStringContainsString('Catatan Aman',$this->pdfText());
        };
    }
}

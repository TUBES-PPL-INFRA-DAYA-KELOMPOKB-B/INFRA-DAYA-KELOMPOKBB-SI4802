<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-25 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Kredensial Tersembunyi.
 * Input: Keutuhan data dan kerahasiaan (fixture unik per TC).
 * Expected Output: Halaman dan PDF tidak memuat kata sandi ataupun hash.
 */
class TC18_25_KredensialTersembunyiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_25_kredensial_tersembunyi(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $p = $this->petugas;
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$d->id;
            $b->visit($list)->assertSee($no);
            $this->actingAs($this->admin);
            foreach ([$url,$detail,$detail.'/cetak'] as $page) {
                $this->get($page)->assertOk()->assertDontSee($p->password,false)->assertDontSee($this->admin->password,false)->assertDontSee(self::PASS);
            }
            $text = $this->pdfText();
            foreach ([$p->password,$this->admin->password,self::PASS] as $secret) {
                $this->assertStringNotContainsString($secret,$text);
            }
        };
    }
}

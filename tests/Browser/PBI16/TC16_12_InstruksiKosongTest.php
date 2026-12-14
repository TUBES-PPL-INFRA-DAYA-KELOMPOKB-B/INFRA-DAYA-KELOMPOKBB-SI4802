<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-12 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Instruksi Kosong.
 * Input: Instruksi wajib diisi (fixture unik per TC).
 * Expected Output: Instruksi kosong dan spasi ditolak.
 */
class TC16_12_InstruksiKosongTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_12_instruksi_kosong(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            foreach (['','   '] as $text) {
                $this->rejectTask(['catatan_instruksi'=>$text],'catatan_instruksi');
            }
        };
    }
}

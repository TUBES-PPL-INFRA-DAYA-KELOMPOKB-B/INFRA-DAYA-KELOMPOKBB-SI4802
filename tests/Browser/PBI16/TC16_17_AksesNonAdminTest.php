<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-17 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Akses Non Admin.
 * Input: Pembatasan akses disposisi (fixture unik per TC).
 * Expected Output: Warga, petugas dan pimpinan ditolak saat membuka dan mengirim formulir.
 */
class TC16_17_AksesNonAdminTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_17_akses_non_admin(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $this->access([['GET',$url],['GET',$form],['POST',$url]],false);
            $this->assertSame(0,$this->countTasks());
        };
    }
}

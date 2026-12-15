<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-18 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Akses Tamu.
 * Input: Pembatasan akses disposisi (fixture unik per TC).
 * Expected Output: Tanpa sesi, akses diarahkan ke login.
 */
class TC16_18_AksesTamuTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_18_akses_tamu(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($url)->assertPathIs('/login');
            $this->access([['GET',$url],['GET',$form],['POST',$url]],true);
            $this->assertSame(0,$this->countTasks());
        };
    }
}

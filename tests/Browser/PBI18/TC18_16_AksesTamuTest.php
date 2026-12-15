<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-16 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Akses Tamu.
 * Input: Otorisasi dokumen (fixture unik per TC).
 * Expected Output: Tanpa sesi semua URL surat meminta login.
 */
class TC18_16_AksesTamuTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_16_akses_tamu(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $detail = $url.'/'.$d->id;
            $routes = [['GET',$url],['GET',$detail],['GET',$detail.'/pdf'],['GET',$detail.'/cetak']];
            $b->visit($detail)->assertPathIs('/login');
            $this->access($routes,true);
        };
    }
}

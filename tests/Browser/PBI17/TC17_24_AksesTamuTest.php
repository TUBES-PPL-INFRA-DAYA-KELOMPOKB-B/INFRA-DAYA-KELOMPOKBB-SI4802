<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-24 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Akses Tamu.
 * Input: Hak akses dan target petugas (fixture unik per TC).
 * Expected Output: Semua endpoint pengelolaan meminta login.
 */
class TC17_24_AksesTamuTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_24_akses_tamu(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $detail = $url.'/'.$p->id;
            $routes = [['GET',$url],['GET',$url.'/create'],['GET',$detail],['GET',$detail.'/edit'],['POST',$url],['PUT',$detail],['PATCH',$detail.'/toggle-status']];
            $b->visit($url)->assertPathIs('/login');
            $this->access($routes,true);
            $this->assertTrue((bool)$p->fresh()->is_active);
        };
    }
}

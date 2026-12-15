<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-23 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Akses Non Admin.
 * Input: Hak akses dan target petugas (fixture unik per TC).
 * Expected Output: Semua endpoint pengelolaan menolak selain admin.
 */
class TC17_23_AksesNonAdminTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_23_akses_non_admin(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$p->id;
            $routes = [['GET',$url],['GET',$url.'/create'],['GET',$detail],['GET',$detail.'/edit'],['POST',$url],['PUT',$detail],['PATCH',$detail.'/toggle-status']];
            $b->visit($list)->assertSee($p->name);
            $this->access($routes,false);
            $this->assertTrue((bool)$p->fresh()->is_active);
        };
    }
}

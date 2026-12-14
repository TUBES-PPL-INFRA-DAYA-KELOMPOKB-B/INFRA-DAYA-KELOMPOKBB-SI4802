<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-05 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Kombinasi Dan Reset.
 * Input: Cari, filter dan reset (fixture unik per TC).
 * Expected Output: Kombinasi filter dan pencarian dapat dikosongkan.
 */
class TC17_05_KombinasiDanResetTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_05_kombinasi_dan_reset(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $off = $this->nonaktif;
            $list = $url.'?search='.$this->tag;
            $b->visit($list.'&status=nonaktif')->assertSee($off->name)->assertDontSee($p->name)->visit($url)->assertInputValue('@input-search','')->assertSee($p->name)->assertSee($off->name);
        };
    }
}

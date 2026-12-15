<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-04 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Filter Status.
 * Input: Cari, filter dan reset (fixture unik per TC).
 * Expected Output: Filter aktif dan nonaktif memisahkan hasil.
 */
class TC17_04_FilterStatusTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_04_filter_status(): void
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
            $b->visit($list.'&status=aktif')->assertSee($p->name)->assertDontSee($off->name)->visit($list.'&status=nonaktif')->assertSee($off->name)->assertDontSee($p->name);
        };
    }
}

<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-29 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Penugasan Bersamaan.
 * Input: Penonaktifan bersamaan dengan disposisi (fixture unik per TC).
 * Expected Output: Penugasan dan penonaktifan bersamaan menjaga konsistensi akun.
 */
class TC17_29_PenugasanBersamaanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_29_penugasan_bersamaan(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $detail = $url.'/'.$p->id;
            $b->visit($detail)->assertSee($p->name);
            $this->race(true);
        };
    }
}

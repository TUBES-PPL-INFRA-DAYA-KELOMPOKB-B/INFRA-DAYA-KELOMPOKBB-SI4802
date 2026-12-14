<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-04 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Reset Pencarian.
 * Input: Pencarian tiket, judul dan reset (fixture unik per TC).
 * Expected Output: Mengosongkan filter mengembalikan kedua tiket.
 */
class TC16_04_ResetPencarianTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_04_reset_pencarian(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $other = $this->report();
            $b->visit($url.'?search_laporan='.$l->nomor_tiket)->assertDontSee($other->nomor_tiket)->visit($url)->assertSee($other->nomor_tiket)->assertSee($l->nomor_tiket);
        };
    }
}

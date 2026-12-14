<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-15 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Laporan Tidak Ada.
 * Input: Laporan tidak memenuhi syarat (fixture unik per TC).
 * Expected Output: ID laporan yang tidak ada ditolak.
 */
class TC16_15_LaporanTidakAdaTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_15_laporan_tidak_ada(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $this->rejectTask(['laporan_id'=>2147483647],'laporan_id');
        };
    }
}

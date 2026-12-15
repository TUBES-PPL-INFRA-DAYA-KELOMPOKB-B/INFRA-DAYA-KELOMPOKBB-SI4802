<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-22 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Penugasan Bersamaan.
 * Input: Pengiriman ganda atau bersamaan (fixture unik per TC).
 * Expected Output: Dua proses membuat tugas pada tiket sama. Tepat satu berhasil.
 */
class TC16_22_PenugasanBersamaanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_22_penugasan_bersamaan(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($form)->assertSee($l->judul);
            $this->race(false);
        };
    }
}

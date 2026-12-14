<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-03 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Pencarian Nihil.
 * Input: Pencarian tiket, judul dan reset (fixture unik per TC).
 * Expected Output: Pencarian tanpa hasil menampilkan pesan.
 */
class TC16_03_PencarianNihilTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_03_pencarian_nihil(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $b->visit($url.'?search_laporan=kosong'.$this->tag)->assertSee('Laporan tidak ditemukan')->assertDontSee($l->nomor_tiket);
        };
    }
}

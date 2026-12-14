<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-02 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Cari Tiket Judul.
 * Input: Pencarian tiket, judul dan reset (fixture unik per TC).
 * Expected Output: Tiket dan judul masing-masing menyaring daftar.
 */
class TC16_02_CariTiketJudulTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_02_cari_tiket_judul(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $other = $this->report();
            foreach ([$l->nomor_tiket,$l->judul] as $term) {
                $b->visit($url.'?search_laporan='.urlencode($term))->assertSee($l->nomor_tiket)->assertDontSee($other->nomor_tiket);
            }
        };
    }
}

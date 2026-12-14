<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-09 / TC05-09 (Exception)
 * Skenario : PIM1 login, Masukkan periode tanggal tidak valid.
 * Masukan  : PERIODE_INVALID (2026-11-15 s/d 2026-11-01)
 * Ekspektasi: Sistem menolak periode dan menampilkan pesan kesalahan.
 */
class TC35_09Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_09(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('ranking_tanggal_mulai').value = '2026-11-15';",
                    "document.getElementById('ranking_tanggal_akhir').value = '2026-11-01';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-ranking')
                ->waitForTextIn('@ranking-notifikasi', 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.')
                ->pause(2000)
                ->assertSeeIn('@ranking-notifikasi', 'Rentang tanggal tidak valid.')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-10 / TC04-10 (Exception)
 * Skenario : PIM1 login, Masukkan rentang tanggal tidak valid.
 * Masukan  : PERIODE_INVALID (2026-11-10 s/d 2026-11-01)
 * Ekspektasi: Sistem menolak periode dan menampilkan pesan kesalahan.
 */
class TC34_10Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_10(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-10';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-01';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-notifikasi', 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.')
                ->pause(2000)
                ->assertSeeIn('@tren-notifikasi', 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-09 / TC06-09 (Exception)
 * Skenario : PIM1 login, Masukkan periode tanggal yang tidak valid.
 * Masukan  : PERIODE_INVALID (2026-11-15 s/d 2026-11-01)
 * Ekspektasi: Sistem menolak periode dan menampilkan pesan kesalahan.
 */
class TC36_09Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_09(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('kpi_tanggal_mulai').value = '2026-11-15';",
                    "document.getElementById('kpi_tanggal_akhir').value = '2026-11-01';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-kpi')
                ->waitForTextIn('@kpi-notifikasi', 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.')
                ->pause(2000)
                ->assertSeeIn('@kpi-notifikasi', 'Rentang tanggal tidak valid.')
                ->pause(2000);
        });
    }
}

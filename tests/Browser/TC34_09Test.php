<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-09 / TC04-09 (Exception)
 * Skenario : PIM1 login, Pilih rentang tanggal tanpa laporan.
 * Masukan  : PERIODE_KOSONG (2024-01-01 s/d 2024-01-05)
 * Ekspektasi: Sistem menampilkan informasi bahwa data laporan tidak ditemukan.
 */
class TC34_09Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_09(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2024-01-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2024-01-05';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-empty-state', 'Belum terdapat data laporan pada periode yang dipilih.')
                ->pause(2000)
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 0 Laporan')
                ->pause(2000);
        });
    }
}

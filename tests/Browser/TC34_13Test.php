<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-13 / TC04-13 (Normal)
 * Skenario : ADM1 telah login, Buka grafik tren melalui dashboard.
 * Masukan  : ADM1
 * Ekspektasi: Sistem menampilkan grafik sesuai hak akses Admin.
 */
class TC34_13Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_13(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adm1)
                ->visit(route('dashboard', [
                    'periode' => 'harian',
                    'tanggal_mulai' => '2026-11-01',
                    'tanggal_akhir' => '2026-11-05',
                ]))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->assertSee('Grafik Tren Laporan per Periode')
                ->assertPresent('@canvas-grafik-tren')
                ->assertSeeIn('@tren-periode-label', 'Periode: Harian')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-07 / TC04-07 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa jumlah laporan pada setiap periode.
 * Masukan  : LAP1, LAP2, LAP3, LAP4 (1-5 November 2026)
 * Ekspektasi: Sistem menampilkan total 4 laporan dengan pengelompokan tanggal yang sesuai.
 */
class TC34_07Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_07(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', [
                    'periode' => 'harian',
                    'tanggal_mulai' => '2026-11-01',
                    'tanggal_akhir' => '2026-11-05',
                ]))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '1 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '2 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '3 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '4 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '5 November 2026:')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-01 / TC04-01 (Normal)
 * Skenario : PIM1 telah login, Buka halaman Dashboard Analitik.
 * Masukan  : PIM1
 * Ekspektasi: Sistem menampilkan halaman dashboard dan grafik tren laporan.
 */
class TC34_01Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_01(): void
    {
        $countBefore = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->assertSee('Grafik Tren Laporan per Periode')
                ->assertPresent('@canvas-grafik-tren')
                ->assertPresent('@filter-jenis-periode')
                ->assertPresent('@filter-tanggal-mulai')
                ->assertPresent('@filter-tanggal-akhir')
                ->assertSeeIn('@tren-periode-label', 'Periode: Bulanan')
                ->pause(2000);
        });

        $this->assertSame($countBefore, LaporanKerusakan::count());
    }
}

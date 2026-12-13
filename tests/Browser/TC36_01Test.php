<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-01 / TC06-01 (Normal)
 * Skenario : PIM1 telah login, Buka halaman Dashboard Analitik & KPI.
 * Masukan  : PIM1
 * Ekspektasi: Sistem menampilkan dashboard KPI dinas.
 */
class TC36_01Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_01(): void
    {
        $countBefore = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertSeeIn('@kpi-dinas-section', 'Indikator KPI Dinas')
                ->assertSeeIn('@kpi-cakupan-wilayah', 'Cakupan: 30 Kecamatan')
                ->assertPresent('@kpi-cards-container')
                ->assertPresent('@canvas-kpi-distribusi-kecamatan')
                ->pause(2000);
        });

        $this->assertSame($countBefore, LaporanKerusakan::count());
    }
}

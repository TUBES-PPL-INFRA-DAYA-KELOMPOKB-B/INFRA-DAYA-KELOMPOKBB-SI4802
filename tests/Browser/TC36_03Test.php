<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-03 / TC06-03 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa jumlah laporan selesai.
 * Masukan  : LAP3 dan LAP4 (berstatus Selesai)
 * Ekspektasi: Sistem menghitung laporan dengan status Selesai (2).
 */
class TC36_03Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertPresent('@kpi-laporan-selesai')
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-02 / TC06-02 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa indikator jumlah laporan masuk.
 * Masukan  : Data laporan tersedia (LAP1..LAP4)
 * Ekspektasi: Sistem menampilkan jumlah laporan masuk sesuai database (4).
 */
class TC36_02Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertPresent('@kpi-laporan-masuk')
                ->assertSeeIn('@kpi-laporan-masuk', '4')
                ->pause(2000);
        });
    }
}

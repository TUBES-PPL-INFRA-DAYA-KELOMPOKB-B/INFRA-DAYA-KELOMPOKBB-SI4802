<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-04 / TC06-04 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa perhitungan persentase penyelesaian.
 * Masukan  : LAP1, LAP2, LAP3, LAP4 (2 selesai dari 4 total)
 * Ekspektasi: Sistem menampilkan persentase penyelesaian sebesar 50%.
 */
class TC36_04Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_04(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertPresent('@kpi-persentase-penyelesaian')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '50%')
                ->pause(2000);
        });
    }
}

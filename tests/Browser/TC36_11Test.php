<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-11 / TC06-11 (Normal)
 * Skenario : ADM1 telah login, Buka halaman Dashboard Analitik & KPI.
 * Masukan  : ADM1
 * Ekspektasi: Sistem menampilkan dashboard sesuai hak akses Admin.
 */
class TC36_11Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_11(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adm1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertSeeIn('@kpi-dinas-section', 'Indikator KPI Dinas')
                ->assertSeeIn('@kpi-laporan-masuk', '4')
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '50%')
                ->pause(2000);
        });
    }
}

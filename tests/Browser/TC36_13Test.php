<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-13 / TC06-13 (Exception)
 * Skenario : PIM1 login; database tidak tersedia, Buka dashboard ketika koneksi database mengalami gangguan.
 * Masukan  : Simulasi database error
 * Ekspektasi: Sistem menampilkan pesan kegagalan pemuatan data KPI.
 */
class TC36_13Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_13(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', ['simulate_kpi_db_error' => 1]))
                ->waitFor('@kpi-notifikasi')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertSeeIn('@kpi-notifikasi', 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-14 / TC06-14 (Normal)
 * Skenario : PIM1 login dan data tersedia, Buka dashboard tanpa memilih periode.
 * Masukan  : Semua filter kosong
 * Ekspektasi: Sistem menampilkan seluruh data laporan yang tersedia sesuai cakupan dashboard.
 */
class TC36_14Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_14(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertInputValue('@kpi-tanggal-mulai', '')
                ->assertInputValue('@kpi-tanggal-akhir', '')
                ->assertSeeIn('@kpi-laporan-masuk', '4')
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '50%')
                ->assertSeeIn('@kpi-ringkasan-statistik', 'Menunggu Verifikasi: 1')
                ->assertSeeIn('@kpi-ringkasan-statistik', 'Diproses: 1')
                ->pause(2000);
        });
    }
}

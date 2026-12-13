<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-05 / TC06-05 (Normal - Status Ketentuan SLA Belum Ditetapkan sesuai Bagian 0)
 * Skenario : PIM1 login dan memeriksa kartu indikator pemenuhan SLA.
 * Catatan  : Parameter SLA pada Bagian 0 masih [BELUM DIISI], sehingga sistem menampilkan
 *            informasi "Ketentuan SLA belum ditetapkan." tanpa angka persentase.
 */
class TC36_05Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_05(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertPresent('@kpi-pemenuhan-sla')
                ->assertSeeIn('@kpi-pemenuhan-sla', 'Ketentuan SLA belum ditetapkan.')
                ->assertDontSeeIn('@kpi-pemenuhan-sla', '%')
                ->pause(2000);
        });
    }
}

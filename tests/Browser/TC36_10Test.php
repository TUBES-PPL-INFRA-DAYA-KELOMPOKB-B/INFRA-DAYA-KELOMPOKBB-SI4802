<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-10 / TC06-10 (Exception - Status Ketentuan SLA Belum Ditetapkan sesuai Bagian 0)
 * Skenario : PIM1 login dan data waktu penanganan SLA tidak lengkap.
 * Catatan  : Parameter SLA pada Bagian 0 masih [BELUM DIISI], sehingga sistem tidak menampilkan
 *            angka persentase SLA yang dikarang dan menampilkan informasi ketentuan SLA belum ditetapkan.
 */
class TC36_10Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_10(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->assertSeeIn('@kpi-pemenuhan-sla', 'Ketentuan SLA belum ditetapkan.')
                ->assertDontSeeIn('@kpi-pemenuhan-sla', '%')
                ->pause(2000);
        });
    }
}

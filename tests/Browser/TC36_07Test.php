<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-07 / TC06-07 (Normal)
 * Skenario : PIM1 login dan data tersedia, Pilih periode tanggal tertentu.
 * Masukan  : PERIODE_VALID (2026-11-01 s/d 2026-11-10)
 * Ekspektasi: Sistem memperbarui seluruh indikator KPI & grafik distribusi sesuai periode tanpa reload.
 */
class TC36_07Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_07(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->script([
                    'window.__pbi36NoReloadMarker = true;',
                    "document.getElementById('kpi_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('kpi_tanggal_akhir').value = '2026-11-10';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-kpi')
                ->waitForTextIn('@kpi-laporan-masuk', '3')
                ->pause(2000)
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '66.7%')
                ->assertSeeIn('@kpi-pemenuhan-sla', 'Ketentuan SLA belum ditetapkan.');

            $distribusiCheck = $browser->script("
                const getVal = (name) => Number(document.querySelector('#kpiDistribusiRincian span[data-kecamatan=\"' + name + '\"]')?.dataset.jumlah ?? -1);
                return [getVal('Coblong'), getVal('Gedebage'), getVal('Sukajadi')];
            ")[0];

            $this->assertSame([1, 1, 1], $distribusiCheck);
            $this->assertTrue($browser->script('return window.__pbi36NoReloadMarker === true;')[0]);
            $browser->pause(2000);
        });
    }
}

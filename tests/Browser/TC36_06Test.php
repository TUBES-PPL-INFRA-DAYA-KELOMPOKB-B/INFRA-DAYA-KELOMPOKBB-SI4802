<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-06 / TC06-06 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa grafik distribusi laporan berdasarkan kecamatan.
 * Masukan  : LAP1, LAP2, LAP3, LAP4
 * Ekspektasi: Sistem menampilkan Coblong 2, Gedebage 1, Sukajadi 1, dan 27 kecamatan lainnya 0.
 */
class TC36_06Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_06(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@canvas-kpi-distribusi-kecamatan')
                ->pause(2000)
                ->assertPresent('@canvas-kpi-distribusi-kecamatan');

            $chipCount = $browser->script("return document.querySelectorAll('#kpiDistribusiRincian > span').length;")[0];
            $this->assertSame(30, $chipCount);

            $distribusiCheck = $browser->script("
                const getVal = (name) => Number(document.querySelector('#kpiDistribusiRincian span[data-kecamatan=\"' + name + '\"]')?.dataset.jumlah ?? -1);
                return [getVal('Coblong'), getVal('Gedebage'), getVal('Sukajadi'), getVal('Antapani')];
            ")[0];

            $this->assertSame([2, 1, 1, 0], $distribusiCheck);
            $browser->pause(2000);
        });
    }
}

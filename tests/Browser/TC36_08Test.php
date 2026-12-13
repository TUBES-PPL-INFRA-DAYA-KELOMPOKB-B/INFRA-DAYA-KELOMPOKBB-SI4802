<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-08 / TC06-08 (Exception)
 * Skenario : PIM1 login, Pilih periode yang tidak memiliki data laporan.
 * Masukan  : PERIODE_KOSONG (2025-01-01 s/d 2025-01-31)
 * Ekspektasi: Sistem menampilkan informasi bahwa data laporan tidak ditemukan.
 */
class TC36_08Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_08(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->scrollIntoView('@kpi-dinas-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('kpi_tanggal_mulai').value = '2025-01-01';",
                    "document.getElementById('kpi_tanggal_akhir').value = '2025-01-31';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-kpi')
                ->waitForTextIn('@kpi-empty-state', 'Belum terdapat data laporan pada periode yang dipilih.')
                ->pause(2000);

            $isHidden = $browser->script("return document.getElementById('kpiContentWrapper').classList.contains('hidden');")[0];
            $this->assertTrue($isHidden);
            $browser->pause(2000);
        });
    }
}

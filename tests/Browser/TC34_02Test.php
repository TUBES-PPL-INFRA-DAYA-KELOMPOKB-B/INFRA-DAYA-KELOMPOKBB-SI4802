<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-02 / TC04-02 (Normal)
 * Skenario : PIM1 login dan data tersedia, Pilih periode harian.
 * Masukan  : PERIODE_HARIAN (2026-11-01 s/d 2026-11-05)
 * Ekspektasi: Sistem menampilkan jumlah laporan berdasarkan tanggal.
 */
class TC34_02Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-05';",
                ]);

            $browser->pause(2000)
                ->select('@filter-jenis-periode', 'harian')
                ->waitForTextIn('@tren-periode-label', 'Periode: Harian')
                ->pause(2000)
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '1 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '2 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '3 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '5 November 2026:')
                ->pause(2000);
        });
    }
}

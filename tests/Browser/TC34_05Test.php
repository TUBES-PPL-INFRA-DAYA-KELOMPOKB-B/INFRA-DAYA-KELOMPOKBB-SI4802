<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-05 / TC04-05 (Normal)
 * Skenario : PIM1 login dan data tersedia, Pilih periode tahunan.
 * Masukan  : PERIODE_TAHUNAN (2026-11-01 s/d 2026-11-05)
 * Ekspektasi: Sistem menampilkan jumlah laporan berdasarkan tahun.
 */
class TC34_05Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_05(): void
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
                ->select('@filter-jenis-periode', 'tahunan')
                ->waitForTextIn('@tren-periode-label', 'Periode: Tahunan')
                ->pause(2000)
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '2026:')
                ->assertSeeIn('@tren-rincian-periode', '4 laporan')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-03 / TC04-03 (Normal)
 * Skenario : PIM1 login dan data tersedia, Pilih periode mingguan.
 * Masukan  : PERIODE_MINGGUAN (2026-11-01 s/d 2026-11-07)
 * Ekspektasi: Sistem mengelompokkan laporan berdasarkan minggu.
 */
class TC34_03Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-07';",
                ]);

            $browser->pause(2000)
                ->select('@filter-jenis-periode', 'mingguan')
                ->waitForTextIn('@tren-periode-label', 'Periode: Mingguan')
                ->pause(2000)
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', 'Minggu ke-1 (November 2026):')
                ->assertSeeIn('@tren-rincian-periode', '4 laporan')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-06 / TC04-06 (Normal)
 * Skenario : PIM1 login dan data tersedia, Pilih rentang tanggal tertentu.
 * Masukan  : Rentang 2026-11-01 s/d 2026-11-03 (LAP1..LAP3)
 * Ekspektasi: Sistem menampilkan grafik sesuai rentang tanggal yang dipilih.
 */
class TC34_06Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_06(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-03';",
                ]);

            $browser->pause(2000)
                ->select('@filter-jenis-periode', 'harian')
                ->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-total-aduan', 'Total Aduan: 3 Laporan')
                ->pause(2000)
                ->assertSeeIn('@tren-rincian-periode', '1 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '3 November 2026:')
                ->assertDontSeeIn('@tren-rincian-periode', '5 November 2026:')
                ->pause(2000);
        });
    }
}

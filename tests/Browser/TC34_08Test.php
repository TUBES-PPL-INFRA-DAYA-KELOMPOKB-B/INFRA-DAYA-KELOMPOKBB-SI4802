<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-08 / TC04-08 (Normal)
 * Skenario : PIM1 login dan grafik telah ditampilkan, Ubah jenis periode grafik.
 * Masukan  : Harian menjadi bulanan
 * Ekspektasi: Sistem memperbarui grafik sesuai jenis periode terbaru tanpa reload halaman.
 */
class TC34_08Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_08(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', [
                    'periode' => 'harian',
                    'tanggal_mulai' => '2026-11-01',
                    'tanggal_akhir' => '2026-11-05',
                ]))
                ->waitFor('@grafik-tren-section')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->assertSeeIn('@tren-periode-label', 'Periode: Harian')
                ->script('window.__pbi34NoReloadMarker = true;');

            $browser->select('@filter-jenis-periode', 'bulanan')
                ->waitForTextIn('@tren-periode-label', 'Periode: Bulanan')
                ->pause(2000)
                ->assertSeeIn('@tren-rincian-periode', 'November 2026:')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->pause(2000);

            $marker = $browser->script('return window.__pbi34NoReloadMarker === true;')[0];
            $this->assertTrue($marker);
        });
    }
}

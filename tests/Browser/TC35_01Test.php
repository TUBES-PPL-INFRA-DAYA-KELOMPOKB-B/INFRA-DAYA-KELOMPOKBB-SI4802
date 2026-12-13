<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-01 / TC05-01 (Normal)
 * Skenario : PIM1 telah login, Buka halaman Dashboard Analitik.
 * Masukan  : PIM1
 * Ekspektasi: Sistem menampilkan tabel ranking kecamatan (30 kecamatan Kota Bandung).
 */
class TC35_01Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_01(): void
    {
        $countBefore = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->assertSeeIn('@ranking-kecamatan-section', 'Tabel Ranking Kecamatan')
                ->assertSeeIn('@ranking-total-kecamatan', 'Cakupan: 30 Kecamatan')
                ->assertSeeIn('@tabel-ranking-kecamatan thead', 'Ranking')
                ->assertSeeIn('@tabel-ranking-kecamatan thead', 'Nama Kecamatan')
                ->assertSeeIn('@tabel-ranking-kecamatan thead', 'Jumlah Aduan')
                ->pause(2000);
        });

        $this->assertSame($countBefore, LaporanKerusakan::count());
    }
}

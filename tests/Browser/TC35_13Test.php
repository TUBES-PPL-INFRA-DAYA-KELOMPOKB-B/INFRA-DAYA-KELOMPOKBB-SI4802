<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-13 / TC05-13 (Normal)
 * Skenario : ADM1 telah login, Buka tabel ranking melalui dashboard.
 * Masukan  : ADM1
 * Ekspektasi: Sistem menampilkan ranking sesuai hak akses Admin.
 */
class TC35_13Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_13(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adm1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->assertSeeIn('@ranking-kecamatan-section', 'Tabel Ranking Kecamatan')
                ->assertSeeIn('@ranking-total-kecamatan', 'Cakupan: 30 Kecamatan')
                ->assertSeeIn('@ranking-total-aduan', 'Total Aduan: 10 Laporan')
                ->assertSeeIn('@tabel-ranking-kecamatan', 'Coblong')
                ->pause(2000);
        });
    }
}

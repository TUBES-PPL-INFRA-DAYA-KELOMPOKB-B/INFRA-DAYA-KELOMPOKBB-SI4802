<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-03 / TC05-03 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa jumlah laporan setiap kecamatan.
 * Masukan  : KEC1 (Coblong dengan 5 laporan)
 * Ekspektasi: Sistem menampilkan jumlah 5 laporan untuk Kecamatan Coblong.
 */
class TC35_03Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000);

            $coblongJumlah = $browser->script("
                const row = document.querySelector('#rankingTableBody tr[data-kecamatan=\"Coblong\"]');
                return row ? Number(row.dataset.jumlah) : -1;
            ")[0];

            $this->assertSame(5, $coblongJumlah);
            $browser->pause(2000);
        });
    }
}

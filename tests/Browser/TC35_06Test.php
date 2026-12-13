<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-06 / TC05-06 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa kecamatan tanpa laporan.
 * Masukan  : KEC4 (Antapani dengan 0 laporan)
 * Ekspektasi: Sistem tetap menampilkan Kecamatan Antapani dengan jumlah 0.
 */
class TC35_06Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_06(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->assertSeeIn('@tabel-ranking-kecamatan', 'Antapani');

            $antapani = $browser->script("
                const row = document.querySelector('#rankingTableBody tr[data-kecamatan=\"Antapani\"]');
                return row ? [Number(row.dataset.ranking), Number(row.dataset.jumlah)] : null;
            ")[0];

            $this->assertNotNull($antapani);
            $this->assertSame(0, $antapani[1]);
            $browser->pause(2000);
        });
    }
}

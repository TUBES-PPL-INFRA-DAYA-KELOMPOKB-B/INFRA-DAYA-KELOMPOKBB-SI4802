<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-04 / TC05-04 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa urutan ranking kecamatan.
 * Masukan  : KEC1, KEC2, KEC3
 * Ekspektasi: Sistem mengurutkan Coblong, Gedebage, dan Sukajadi berdasarkan jumlah laporan.
 */
class TC35_04Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_04(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000);

            $topNames = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 3).map(tr => tr.dataset.kecamatan);
            ")[0];

            $this->assertSame(['Coblong', 'Gedebage', 'Sukajadi'], $topNames);
            $browser->pause(2000);
        });
    }
}

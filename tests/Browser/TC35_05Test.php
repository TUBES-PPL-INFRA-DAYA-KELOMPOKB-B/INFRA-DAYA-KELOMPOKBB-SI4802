<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-05 / TC05-05 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa pemberian nomor ranking.
 * Masukan  : KEC1, KEC2, KEC3
 * Ekspektasi: Sistem memberikan ranking 1, 2, dan 3 sesuai jumlah laporan.
 */
class TC35_05Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_05(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000);

            $topThree = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 3).map(tr => [
                    Number(tr.dataset.ranking),
                    tr.dataset.kecamatan,
                    Number(tr.dataset.jumlah)
                ]);
            ")[0];

            $this->assertSame([
                [1, 'Coblong', 5],
                [2, 'Gedebage', 3],
                [3, 'Sukajadi', 2],
            ], $topThree);

            $browser->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-10 / TC05-10 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa ranking ketika terdapat jumlah laporan yang sama.
 * Masukan  : DATA_RANKING_SAMA (Buahbatu 3 laporan, Gedebage 3 laporan)
 * Ekspektasi: Sistem menampilkan ranking dengan aturan pengurutan yang konsisten (A-Z).
 */
class TC35_10Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_10(): void
    {
        $this->insertFixtureLaporan('INFRA-35-011', 'Buahbatu', '2026-11-02 08:00:00');
        $this->insertFixtureLaporan('INFRA-35-012', 'Buahbatu', '2026-11-03 08:00:00');
        $this->insertFixtureLaporan('INFRA-35-013', 'Buahbatu', '2026-11-04 08:00:00');

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000);

            $topFour = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 4).map(tr => [
                    Number(tr.dataset.ranking),
                    tr.dataset.kecamatan,
                    Number(tr.dataset.jumlah)
                ]);
            ")[0];

            $this->assertSame([
                [1, 'Coblong', 5],
                [2, 'Buahbatu', 3],
                [3, 'Gedebage', 3],
                [4, 'Sukajadi', 2],
            ], $topFour);

            $browser->pause(2000);
        });
    }
}

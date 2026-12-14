<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-02 / TC05-02 (Normal)
 * Skenario : PIM1 login dan data tersedia, Periksa pengelompokan laporan berdasarkan kecamatan.
 * Masukan  : KEC1 (Coblong), KEC2 (Gedebage), KEC3 (Sukajadi)
 * Ekspektasi: Sistem mengelompokkan laporan sesuai kecamatan masing-masing.
 */
class TC35_02Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->assertSeeIn('@tabel-ranking-kecamatan', 'Coblong')
                ->assertSeeIn('@tabel-ranking-kecamatan', 'Gedebage')
                ->assertSeeIn('@tabel-ranking-kecamatan', 'Sukajadi')
                ->assertSeeIn('@ranking-total-aduan', 'Total Aduan: 10 Laporan')
                ->pause(2000);

            $rowCount = $browser->script("return document.querySelectorAll('#rankingTableBody tr').length;")[0];
            $this->assertSame(30, $rowCount);
        });
    }
}

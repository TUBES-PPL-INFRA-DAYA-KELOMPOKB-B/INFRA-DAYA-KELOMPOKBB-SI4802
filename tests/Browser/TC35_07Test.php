<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-07 / TC05-07 (Normal)
 * Skenario : PIM1 login dan data tersedia, Pilih periode tanggal tertentu.
 * Masukan  : PERIODE_VALID (2026-11-01 s/d 2026-11-10)
 * Ekspektasi: Sistem memperbarui jumlah laporan dan urutan ranking sesuai periode yang dipilih tanpa reload.
 */
class TC35_07Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_07(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->script([
                    'window.__pbi35NoReloadMarker = true;',
                    "document.getElementById('ranking_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('ranking_tanggal_akhir').value = '2026-11-10';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-ranking')
                ->waitForTextIn('@ranking-total-aduan', 'Total Aduan: 6 Laporan')
                ->pause(2000)
                ->assertSeeIn('@ranking-total-kecamatan', 'Cakupan: 30 Kecamatan');

            $topThree = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 3).map(tr => [
                    Number(tr.dataset.ranking),
                    tr.dataset.kecamatan,
                    Number(tr.dataset.jumlah)
                ]);
            ")[0];

            $this->assertSame([
                [1, 'Gedebage', 3],
                [2, 'Sukajadi', 2],
                [3, 'Coblong', 1],
            ], $topThree);

            $marker = $browser->script('return window.__pbi35NoReloadMarker === true;')[0];
            $this->assertTrue($marker);
            $browser->pause(2000);
        });
    }
}

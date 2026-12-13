<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-08 / TC05-08 (Exception)
 * Skenario : PIM1 login, Pilih periode tanpa data laporan.
 * Masukan  : PERIODE_KOSONG (2025-01-01 s/d 2025-01-31)
 * Ekspektasi: Sistem menampilkan informasi bahwa data ranking belum tersedia.
 */
class TC35_08Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_08(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->script([
                    "document.getElementById('ranking_tanggal_mulai').value = '2025-01-01';",
                    "document.getElementById('ranking_tanggal_akhir').value = '2025-01-31';",
                ]);

            $browser->pause(2000)
                ->press('@btn-terapkan-ranking')
                ->waitForTextIn('@ranking-empty-state', 'Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.')
                ->pause(2000)
                ->assertSeeIn('@ranking-total-aduan', 'Total Aduan: 0 Laporan')
                ->pause(2000);
        });
    }
}

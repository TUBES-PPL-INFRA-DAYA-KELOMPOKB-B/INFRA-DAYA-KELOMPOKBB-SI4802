<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-12 / TC05-12 (Exception)
 * Skenario : PIM1 login; database tidak tersedia, Buka tabel ranking ketika koneksi database mengalami gangguan.
 * Masukan  : Simulasi database error
 * Ekspektasi: Sistem menampilkan pesan kegagalan pemuatan data ranking.
 */
class TC35_12Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_12(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', ['simulate_ranking_db_error' => 1]))
                ->waitFor('@ranking-notifikasi')
                ->scrollIntoView('@ranking-kecamatan-section')
                ->pause(2000)
                ->assertSeeIn('@ranking-notifikasi', 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.')
                ->pause(2000);
        });
    }
}

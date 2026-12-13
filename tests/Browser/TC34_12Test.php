<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-12 / TC04-12 (Exception)
 * Skenario : PIM1 login; database tidak tersedia, Buka grafik ketika koneksi database mengalami gangguan.
 * Masukan  : Simulasi database error
 * Ekspektasi: Sistem menampilkan pesan kegagalan pemuatan grafik.
 */
class TC34_12Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_12(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', ['simulate_db_error' => 1]))
                ->waitFor('@tren-notifikasi')
                ->scrollIntoView('@grafik-tren-section')
                ->pause(2000)
                ->assertSeeIn('@tren-notifikasi', 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.')
                ->pause(2000);
        });
    }
}

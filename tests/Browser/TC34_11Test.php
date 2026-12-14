<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * TC34-11 / TC04-11 (Exception)
 * Skenario : GUEST belum login, Akses halaman grafik tren secara langsung.
 * Masukan  : Request tanpa sesi login
 * Ekspektasi: Sistem mengarahkan pengguna ke halaman login atau menolak akses.
 */
class TC34_11Test extends DuskTestCase
{
    use SeedsPbi34TrendData;

    public function testTC34_11(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('dashboard'))
                ->pause(2000)
                ->assertPathIs('/login')
                ->assertSee('Masuk')
                ->pause(2000);
        });
    }
}

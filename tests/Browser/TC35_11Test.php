<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * TC35-11 / TC05-11 (Exception)
 * Skenario : GUEST belum login, Akses halaman ranking secara langsung.
 * Masukan  : Request tanpa sesi login
 * Ekspektasi: Sistem mengarahkan pengguna ke halaman login atau menolak akses.
 */
class TC35_11Test extends DuskTestCase
{
    use SeedsPbi35RankingData;

    public function testTC35_11(): void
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

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * TC36-12 / TC06-12 (Exception)
 * Skenario : GUEST belum login, Akses dashboard secara langsung.
 * Masukan  : Request tanpa sesi login
 * Ekspektasi: Sistem mengarahkan pengguna ke halaman login atau menolak akses.
 */
class TC36_12Test extends DuskTestCase
{
    use SeedsPbi36KpiData;

    public function testTC36_12(): void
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

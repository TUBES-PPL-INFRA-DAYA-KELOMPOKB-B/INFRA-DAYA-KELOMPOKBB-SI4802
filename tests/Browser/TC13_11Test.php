<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-11 (Exception)
 * Skenario : GUEST belum login, Akses halaman Daftar Aduan secara langsung.
 * Masukan  : Request tanpa sesi login
 * Ekspektasi: Sistem mengarahkan pengguna ke halaman login atau menolak akses.
 */
class TC13_11Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_11(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->assertPathIs('/login')
                ->assertSee('Masuk')
                ->assertSee('Email')
                ->assertSee('Password')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-12 (Exception)
 * Skenario : GUEST belum login, Akses halaman detail atau aksi verifikasi secara langsung.
 * Masukan  : Request tanpa sesi login
 * Ekspektasi: Sistem mengarahkan pengguna ke halaman login atau menolak akses.
 */
class TC14_12Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_12(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->assertPathIs('/login')
                ->pause(2000)
                ->assertSee('Masuk')
                ->pause(2000);
        });
    }
}

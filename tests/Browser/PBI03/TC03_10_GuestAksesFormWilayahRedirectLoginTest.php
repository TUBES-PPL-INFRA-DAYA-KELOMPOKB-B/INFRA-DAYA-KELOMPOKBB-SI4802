<?php

namespace Tests\Browser\PBI03;

use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-10 [Exception]
 * Prasyarat: Pengguna belum login (guest)
 * Langkah Pengujian: Mengakses form lapor tanpa autentikasi
 * Input: Request tanpa autentikasi
 * Expected Output: Dialihkan ke halaman login; data aman
 */
class TC03_10_GuestAksesFormWilayahRedirectLoginTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_10_guest_akses_form_lapor_dialihkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->maximize()
                ->logout()
                ->visit(route('warga.laporan.create'))
                ->pause(1500)
                ->assertRouteIs('login')
                ->visit(route('warga.laporan.pilih-wilayah'))
                ->pause(1500)
                ->assertRouteIs('login');
        });
    }
}

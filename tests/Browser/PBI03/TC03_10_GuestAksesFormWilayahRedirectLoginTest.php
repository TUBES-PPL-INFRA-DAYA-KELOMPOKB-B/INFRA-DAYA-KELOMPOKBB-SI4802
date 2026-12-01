<?php

namespace Tests\Browser\PBI03;

use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-10 [Normal - Publik]
 * Prasyarat: Pengguna belum login (guest)
 * Langkah Pengujian: Mengakses form lapor dan pilih wilayah tanpa autentikasi
 * Input: Request tanpa autentikasi
 * Expected Output: Halaman form lapor dan pilih wilayah terbuka tanpa redirect ke login
 */
class TC03_10_GuestAksesFormWilayahRedirectLoginTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_10_guest_akses_form_lapor_tanpa_login_berhasil(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->maximize()
                ->logout()
                ->visit(route('warga.laporan.create'))
                ->pause(1500)
                ->assertRouteIs('warga.laporan.create')
                ->assertSee('Lapor Kerusakan Infrastruktur')
                ->visit(route('warga.laporan.pilih-wilayah'))
                ->pause(1500)
                ->assertRouteIs('warga.laporan.pilih-wilayah')
                ->assertSee('Pilih wilayah kerusakan');
        });
    }
}

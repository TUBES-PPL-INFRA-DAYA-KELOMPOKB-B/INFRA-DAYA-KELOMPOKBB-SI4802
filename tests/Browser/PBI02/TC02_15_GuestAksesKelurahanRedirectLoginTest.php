<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-15 [Exception]
 * Prasyarat: Pengguna belum login (guest)
 * Langkah Pengujian: Mengakses halaman kelola kelurahan tanpa sesi aktif
 * Input: Request tanpa autentikasi
 * Expected Output: Dialihkan ke form login; tidak ada data yang dapat diakses atau diubah
 */
class TC02_15_GuestAksesKelurahanRedirectLoginTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_15_guest_akses_kelurahan_dialihkan_ke_login(): void
    {
        $kec1 = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $kel1 = Kelurahan::where('nama_kelurahan', 'Dago')->firstOrFail();

        $this->browse(function (Browser $browser) {
            $browser->maximize()
                ->logout()
                ->visit(route('admin.kelurahan.index'))
                ->pause(1800)
                ->assertRouteIs('login');
        });

        $this->assertDatabaseHas('kelurahan', [
            'id' => $kel1->id,
            'nama_kelurahan' => 'Dago',
        ]);
    }
}

<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-12 [Exception]
 * Prasyarat: Pengguna belum login
 * Langkah Pengujian: Akses daftar kecamatan tanpa sesi login
 * Input: Request tanpa sesi
 * Expected Output: Diminta autentikasi / dialihkan ke halaman login; data tetap
 */
class TC01_12_PenggunaBelumLoginMutasi302Test extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_12_pengguna_belum_login_dialihkan_ke_halaman_login_302(): void
    {
        $kec = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();

        $this->browse(function (Browser $browser) {
            $browser->maximize()
                ->logout()
                ->visit(route('admin.kecamatan.index'))
                ->pause(1800)
                ->assertRouteIs('login');
        });

        $this->assertDatabaseHas('kecamatan', [
            'id' => $kec->id,
            'nama_kecamatan' => 'Coblong',
        ]);
    }
}

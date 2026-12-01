<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-01 [Normal]
 * Prasyarat: ADM1 login; KEL1/KEL2 tersedia
 * Langkah Pengujian: Buka menu Kelola Kelurahan
 * Input: Sesi ADM1
 * Expected Output: Daftar kelurahan tampil lengkap beserta nama kecamatan induknya
 */
class TC02_01_BukaMenuKelolaKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_01_buka_menu_kelola_kelurahan_tampil_lengkap(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pageKels = Kelurahan::with('kecamatan')->orderBy('nama_kelurahan')->take(2)->get();
        $kel1 = $pageKels[0];
        $kel2 = $pageKels[1];
        $kec1 = $kel1->kecamatan;

        $this->browse(function (Browser $browser) use ($adm1, $kec1, $kel1, $kel2) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->pause(1000)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1500)
                ->assertSee('Kelola data kelurahan')
                ->assertSee('Daftar kelurahan')
                ->assertSee('Tambah / ubah kelurahan')
                ->assertSee($kel1->nama_kelurahan)
                ->assertSee($kel1->kode_kelurahan)
                ->assertSee($kel2->nama_kelurahan)
                ->assertSee($kec1->nama_kecamatan)
                ->pause(2500);
        });
    }
}

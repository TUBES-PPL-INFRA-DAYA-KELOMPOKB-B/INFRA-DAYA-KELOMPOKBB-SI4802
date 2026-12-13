<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-01 [Normal]
 * Prasyarat: ADM1 login; KEC1/KEC2 tersedia
 * Langkah Pengujian: Buka menu Kelola Kecamatan
 * Input: Sesi ADM1
 * Expected Output: Seluruh data kecamatan tampil; antarmuka kelola termuat
 */
class TC01_01_BukaMenuKelolaKecamatanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_01_seluruh_data_kecamatan_tampil_dan_antarmuka_kelola_termuat(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pageKecs = Kecamatan::orderBy('nama_kecamatan')->take(2)->get();
        $kec1 = $pageKecs[0];
        $kec2 = $pageKecs[1];

        $this->browse(function (Browser $browser) use ($adm1, $kec1, $kec2) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->pause(1000)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1500)
                ->assertSee('Kelola data kecamatan')
                ->assertSee('Daftar kecamatan')
                ->assertSee('Tambah / ubah kecamatan')
                ->assertSee($kec1->nama_kecamatan)
                ->assertSee($kec1->kode_kecamatan)
                ->assertSee($kec2->nama_kecamatan)
                ->assertSee($kec2->kode_kecamatan)
                ->pause(3000);
        });
    }
}

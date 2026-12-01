<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-07 [Normal]
 * Prasyarat: ADM1 login; KEC1 tersedia
 * Langkah Pengujian: Kelola KEC1 -> ubah nama -> simpan -> muat ulang
 * Input: KEC1; Nama baru: "Coblong Raya"
 * Expected Output: Nama kecamatan terbarui di UI dan database; kode tetap
 */
class TC01_07_UbahNamaKecamatanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_07_ubah_nama_kecamatan_terbarui_di_ui_dan_database(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::firstOrCreate([
            'kode_kecamatan' => '32.73.08',
            'nama_kecamatan' => 'Coblong',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($adm1, $kec1) {
                $browser->maximize()
                    ->visualLogin($adm1)
                    ->visit(route('admin.kecamatan.index', ['edit_id' => $kec1->id]))
                    ->pause(1000)
                    ->clear('nama_kecamatan')
                    ->typeSlowly('nama_kecamatan', 'Coblong Raya', 120)
                    ->pause(700)
                    ->click('@submit-btn')
                    ->waitForText('Data kecamatan berhasil diperbarui.')
                    ->pause(1000)
                    ->visit(route('admin.kecamatan.index', ['search' => 'Coblong Raya']))
                    ->pause(1500)
                    ->assertSee('Coblong Raya')
                    ->assertSee('32.73.08');
            });

            $this->assertDatabaseHas('kecamatan', [
                'id' => $kec1->id,
                'kode_kecamatan' => '32.73.08',
                'nama_kecamatan' => 'Coblong Raya',
            ]);
        } finally {
            $kec1->update(['nama_kecamatan' => 'Coblong']);
        }
    }
}

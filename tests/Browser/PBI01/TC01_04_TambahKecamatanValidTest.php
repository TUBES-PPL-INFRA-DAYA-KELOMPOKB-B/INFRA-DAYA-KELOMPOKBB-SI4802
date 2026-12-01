<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-04 [Normal]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Buka form Tambah -> isi data valid -> simpan
 * Input: Kode: "32.73.30"; Nama: "Rancasari"
 * Expected Output: Data tersimpan di UI dan database; muncul notifikasi berhasil
 */
class TC01_04_TambahKecamatanValidTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_04_tambah_kecamatan_data_valid_tersimpan_di_ui_dan_database(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Kecamatan::where('kode_kecamatan', '32.73.30')->delete();

        try {
            $this->browse(function (Browser $browser) use ($adm1) {
                $browser->maximize()
                    ->visualLogin($adm1)
                    ->visit(route('admin.kecamatan.index'))
                    ->pause(1200)
                    ->typeSlowly('kode_kecamatan', '32.73.30', 150)
                    ->pause(600)
                    ->typeSlowly('nama_kecamatan', 'Rancasari', 150)
                    ->pause(800)
                    ->click('@submit-btn')
                    ->waitForText('Data kecamatan baru berhasil ditambahkan.')
                    ->assertSee('Data kecamatan baru berhasil ditambahkan.')
                    ->visit(route('admin.kecamatan.index', ['search' => '32.73.30']))
                    ->pause(1000)
                    ->assertSee('Rancasari')
                    ->assertSee('32.73.30')
                    ->pause(1500);
            });

            $this->assertDatabaseHas('kecamatan', [
                'kode_kecamatan' => '32.73.30',
                'nama_kecamatan' => 'Rancasari',
            ]);
        } finally {
            Kecamatan::where('kode_kecamatan', '32.73.30')->delete();
        }
    }
}

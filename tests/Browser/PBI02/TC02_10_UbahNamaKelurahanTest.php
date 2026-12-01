<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-10 [Normal]
 * Prasyarat: ADM1 login; KEL1 tersedia
 * Langkah Pengujian: Kelola KEL1 -> ubah nama kelurahan -> simpan -> muat ulang
 * Input: KEL1; Nama baru: "Dago Pojok"
 * Expected Output: Nama kelurahan terbarui di database dan antarmuka; relasi kecamatan tetap
 */
class TC02_10_UbahNamaKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_10_ubah_nama_kelurahan_terbarui(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::firstOrCreate([
            'kode_kecamatan' => '32.73.08',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kel1 = Kelurahan::firstOrCreate([
            'kecamatan_id' => $kec1->id,
            'kode_kelurahan' => '3273081001',
            'nama_kelurahan' => 'Dago',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($adm1, $kec1, $kel1) {
                $browser->maximize()
                    ->visualLogin($adm1)
                    ->visit(route('admin.kelurahan.index', ['edit_id' => $kel1->id]))
                    ->pause(1000)
                    ->clear('nama_kelurahan')
                    ->typeSlowly('nama_kelurahan', 'Dago Pojok', 120)
                    ->pause(700)
                    ->click('@submit-btn')
                    ->waitForText('Data kelurahan berhasil diperbarui.')
                    ->pause(1000)
                    ->visit(route('admin.kelurahan.index', ['kecamatan_id' => $kec1->id]))
                    ->pause(1500)
                    ->assertSee('Dago Pojok')
                    ->assertSee('Coblong');
            });

            $this->assertDatabaseHas('kelurahan', [
                'id' => $kel1->id,
                'kecamatan_id' => $kec1->id,
                'kode_kelurahan' => '3273081001',
                'nama_kelurahan' => 'Dago Pojok',
            ]);
        } finally {
            $kel1->update(['nama_kelurahan' => 'Dago']);
        }
    }
}

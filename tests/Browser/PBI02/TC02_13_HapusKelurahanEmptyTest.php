<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-13 [Normal]
 * Prasyarat: ADM1 login; KEL_EMPTY tersedia
 * Langkah Pengujian: Pilih Hapus pada KEL_EMPTY -> konfirmasi hapus
 * Input: ID: KEL_EMPTY (bebas relasi)
 * Expected Output: Data berhasil terhapus dari tabel kelurahan; baris hilang dari tampilan
 */
class TC02_13_HapusKelurahanEmptyTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_13_hapus_kelurahan_empty_berhasil(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::firstOrCreate([
            'kode_kecamatan' => '32.73.08',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelEmpty = Kelurahan::firstOrCreate([
            'kecamatan_id' => $kec1->id,
            'kode_kelurahan' => '3273081099',
            'nama_kelurahan' => 'Kelurahan Kosong',
        ]);

        $this->browse(function (Browser $browser) use ($adm1, $kelEmpty) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index', ['edit_id' => $kelEmpty->id]))
                ->pause(1200)
                ->press('Hapus kelurahan')
                ->waitForText('Data kelurahan berhasil dihapus.')
                ->assertSee('Data kelurahan berhasil dihapus.')
                ->assertDontSee('Kelurahan Kosong')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kelurahan', [
            'id' => $kelEmpty->id,
        ]);
    }
}

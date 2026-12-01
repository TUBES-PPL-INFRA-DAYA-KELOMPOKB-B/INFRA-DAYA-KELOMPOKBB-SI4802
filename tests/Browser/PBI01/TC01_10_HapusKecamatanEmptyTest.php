<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-10 [Normal]
 * Prasyarat: ADM1 login; KEC_EMPTY tersedia
 * Langkah Pengujian: Pilih Hapus pada KEC_EMPTY -> konfirmasi
 * Input: KEC_EMPTY; konfirmasi Hapus
 * Expected Output: Data terhapus dari tabel database; baris hilang dari daftar
 */
class TC01_10_HapusKecamatanEmptyTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_10_hapus_kecamatan_tanpa_kelurahan_berhasil(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kecEmpty = Kecamatan::firstOrCreate([
            'kode_kecamatan' => '32.73.99',
            'nama_kecamatan' => 'Kecamatan Kosong',
        ]);

        $this->browse(function (Browser $browser) use ($adm1, $kecEmpty) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index', ['edit_id' => $kecEmpty->id]))
                ->pause(1200)
                ->press('Hapus')
                ->waitForText('Data kecamatan berhasil dihapus.')
                ->assertSee('Data kecamatan berhasil dihapus.')
                ->assertDontSee('Kecamatan Kosong')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kecamatan', [
            'id' => $kecEmpty->id,
        ]);
    }
}

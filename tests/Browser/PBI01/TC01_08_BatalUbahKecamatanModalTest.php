<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-08 [Normal]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Ubah nilai pada modal/panel -> pilih Batal
 * Input: Perubahan sementara; Batal
 * Expected Output: Panel kembali/tertutup; nilai data asli tidak berubah
 */
class TC01_08_BatalUbahKecamatanModalTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_08_batal_ubah_kecamatan_nilai_data_asli_tidak_berubah(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $firstKec = Kecamatan::orderBy('nama_kecamatan')->first();

        $this->browse(function (Browser $browser) use ($adm1, $firstKec) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index', ['edit_id' => $firstKec->id]))
                ->pause(1000)
                ->clear('nama_kecamatan')
                ->typeSlowly('nama_kecamatan', 'Nama Perubahan Batal', 120)
                ->pause(800)
                ->clickLink('Batal')
                ->pause(1500)
                ->assertSee($firstKec->nama_kecamatan)
                ->assertDontSee('Nama Perubahan Batal');
        });

        $this->assertDatabaseHas('kecamatan', [
            'id' => $firstKec->id,
            'kode_kecamatan' => $firstKec->kode_kecamatan,
            'nama_kecamatan' => $firstKec->nama_kecamatan,
        ]);
    }
}

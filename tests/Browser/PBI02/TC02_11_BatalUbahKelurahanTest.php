<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-11 [Normal]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Ubah data pada modal/form kelola -> tekan tombol Batal
 * Input: Perubahan data sementara; klik Batal
 * Expected Output: Form edit kembali; nilai data asli di database tidak mengalami perubahan
 */
class TC02_11_BatalUbahKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_11_batal_ubah_kelurahan_data_asli_tetap(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $firstKel = Kelurahan::orderBy('nama_kelurahan')->first();

        $this->browse(function (Browser $browser) use ($adm1, $firstKel) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index', ['edit_id' => $firstKel->id]))
                ->pause(1000)
                ->clear('nama_kelurahan')
                ->typeSlowly('nama_kelurahan', 'Nama Perubahan Batal', 120)
                ->pause(800)
                ->clickLink('Batal')
                ->pause(1500)
                ->assertSee($firstKel->nama_kelurahan)
                ->assertDontSee('Nama Perubahan Batal');
        });

        $this->assertDatabaseHas('kelurahan', [
            'id' => $firstKel->id,
            'nama_kelurahan' => $firstKel->nama_kelurahan,
        ]);
    }
}

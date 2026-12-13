<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-05 [Normal]
 * Prasyarat: ADM1 login; KEC1 tersedia
 * Langkah Pengujian: Buka form Tambah -> pilih KEC1, isi kode dan nama valid -> simpan
 * Input: KEC1; Kode: "3273081006"; Nama: "Sadang Serang"
 * Expected Output: Data tersimpan di database; tabel diperbarui dan alert sukses muncul
 */
class TC02_05_TambahKelurahanValidTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_05_tambah_kelurahan_valid_tersimpan(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();

        Kelurahan::where('kode_kelurahan', '3273191099')->delete();

        try {
            $this->browse(function (Browser $browser) use ($adm1, $coblong) {
                $browser->maximize()
                    ->visualLogin($adm1)
                    ->visit(route('admin.kelurahan.index'))
                    ->pause(1000)
                    ->select('#kecamatan_id', (string) $coblong->id)
                    ->pause(500)
                    ->typeSlowly('kode_kelurahan', '3273191099', 120)
                    ->pause(500)
                    ->typeSlowly('nama_kelurahan', 'Kelurahan Uji Baru', 120)
                    ->pause(800)
                    ->click('@submit-btn')
                    ->waitForText('Data kelurahan baru berhasil ditambahkan.')
                    ->assertSee('Data kelurahan baru berhasil ditambahkan.')
                    ->visit(route('admin.kelurahan.index', ['search' => '3273191099']))
                    ->pause(1000)
                    ->assertSee('Kelurahan Uji Baru')
                    ->assertSee('3273191099')
                    ->pause(1500);
            });

            $this->assertDatabaseHas('kelurahan', [
                'kecamatan_id' => $coblong->id,
                'kode_kelurahan' => '3273191099',
                'nama_kelurahan' => 'Kelurahan Uji Baru',
            ]);
        } finally {
            Kelurahan::where('kode_kelurahan', '3273191099')->delete();
        }
    }
}

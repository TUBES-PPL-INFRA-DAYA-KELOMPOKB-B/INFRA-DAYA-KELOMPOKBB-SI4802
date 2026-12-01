<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-06 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Form Tambah: isi kode dan nama, tetapi kosongkan kecamatan induk
 * Input: kecamatan_id = NULL; Kode valid; Nama valid
 * Expected Output: Validasi gagal; ditolak dengan pesan "Pilihan kecamatan wajib dipilih."
 */
class TC02_06_TambahKelurahanTanpaKecamatanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_06_tambah_kelurahan_tanpa_kecamatan_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($adm1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->script("document.getElementById('kecamatan_id').removeAttribute('required');");

            $browser->select('#kecamatan_id', '')
                ->pause(400)
                ->typeSlowly('kode_kelurahan', '3273081006', 120)
                ->pause(400)
                ->typeSlowly('nama_kelurahan', 'Sadang Serang', 120)
                ->pause(700)
                ->click('@submit-btn')
                ->waitForText('Pilihan kecamatan wajib dipilih.')
                ->assertSee('Pilihan kecamatan wajib dipilih.')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kelurahan', [
            'kode_kelurahan' => '3273081006',
        ]);
    }
}

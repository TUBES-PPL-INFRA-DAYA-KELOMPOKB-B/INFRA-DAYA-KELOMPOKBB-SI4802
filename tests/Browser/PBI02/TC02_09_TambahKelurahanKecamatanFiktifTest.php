<?php

namespace Tests\Browser\PBI02;

use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-09 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Kirim penambahan dengan ID kecamatan induk fiktif (999)
 * Input: kecamatan_id = 999; Kode valid; Nama valid
 * Expected Output: Ditolak (foreign key integrity validation); data tidak tersimpan
 */
class TC02_09_TambahKelurahanKecamatanFiktifTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_09_tambah_kelurahan_kecamatan_fiktif_ditolak(): void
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
                ->script("
                    var sel = document.getElementById('kecamatan_id');
                    var opt = document.createElement('option');
                    opt.value = '999';
                    opt.text = 'Kecamatan Fiktif';
                    sel.appendChild(opt);
                ");

            $browser->select('#kecamatan_id', '999')
                ->pause(500)
                ->typeSlowly('kode_kelurahan', '3273081999', 120)
                ->pause(400)
                ->typeSlowly('nama_kelurahan', 'Kelurahan Fiktif', 120)
                ->pause(700)
                ->click('@submit-btn')
                ->waitForText('Kecamatan yang dipilih tidak valid.')
                ->assertSee('Kecamatan yang dipilih tidak valid.')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kelurahan', [
            'kode_kelurahan' => '3273081999',
        ]);
    }
}

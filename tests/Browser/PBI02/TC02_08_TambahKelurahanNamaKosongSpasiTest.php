<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-08 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Kirim form tambah dengan nama kelurahan kosong atau hanya spasi
 * Input: KEC1; Kode: "3273081007"; Nama: "" dan " "
 * Expected Output: Ditolak; muncul pesan error nama kelurahan wajib diisi
 */
class TC02_08_TambahKelurahanNamaKosongSpasiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_08_tambah_kelurahan_nama_kosong_dan_spasi_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();

        $this->browse(function (Browser $browser) use ($adm1, $kec1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->script("document.getElementById('nama_kelurahan').removeAttribute('required');");

            $browser->select('#kecamatan_id', (string) $kec1->id)
                ->pause(400)
                ->typeSlowly('kode_kelurahan', '3273081007', 120)
                ->pause(400)
                ->type('nama_kelurahan', '')
                ->pause(600)
                ->click('@submit-btn')
                ->waitForText('Nama kelurahan wajib diisi.')
                ->assertSee('Nama kelurahan wajib diisi.')
                ->pause(1200);

            $browser->script("document.getElementById('nama_kelurahan').removeAttribute('required');");

            $browser->select('#kecamatan_id', (string) $kec1->id)
                ->pause(400)
                ->clear('kode_kelurahan')
                ->typeSlowly('kode_kelurahan', '3273081007', 120)
                ->pause(400)
                ->typeSlowly('nama_kelurahan', '   ', 120)
                ->pause(600)
                ->click('@submit-btn')
                ->waitForText('Nama kelurahan wajib diisi.')
                ->assertSee('Nama kelurahan wajib diisi.')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kelurahan', [
            'kode_kelurahan' => '3273081007',
        ]);
    }
}

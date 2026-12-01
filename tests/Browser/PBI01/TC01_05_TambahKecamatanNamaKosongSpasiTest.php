<?php

namespace Tests\Browser\PBI01;

use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-05 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Kirim penambahan dengan nama kecamatan kosong dan hanya spasi
 * Input: Kode: "32.73.31"; Nama: "" dan " "
 * Expected Output: Ditolak; muncul pesan nama kecamatan wajib diisi
 */
class TC01_05_TambahKecamatanNamaKosongSpasiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_05_tambah_kecamatan_nama_kosong_dan_spasi_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($adm1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1000)
                ->script("document.getElementById('nama_kecamatan').removeAttribute('required');");

            $browser->typeSlowly('kode_kecamatan', '32.73.31', 120)
                ->pause(500)
                ->type('nama_kecamatan', '')
                ->pause(600)
                ->click('@submit-btn')
                ->waitForText('Nama kecamatan wajib diisi.')
                ->assertSee('Nama kecamatan wajib diisi.')
                ->pause(1200);

            $browser->script("document.getElementById('nama_kecamatan').removeAttribute('required');");

            $browser->clear('kode_kecamatan')
                ->typeSlowly('kode_kecamatan', '32.73.31', 120)
                ->pause(500)
                ->typeSlowly('nama_kecamatan', '   ', 120)
                ->pause(600)
                ->click('@submit-btn')
                ->waitForText('Nama kecamatan wajib diisi.')
                ->assertSee('Nama kecamatan wajib diisi.')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kecamatan', [
            'kode_kecamatan' => '32.73.31',
        ]);
    }
}

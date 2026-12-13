<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-07 [Exception]
 * Prasyarat: ADM1 login; KEL1 tersedia
 * Langkah Pengujian: Tambah kelurahan baru dengan kode yang sama dengan KEL1
 * Input: KEC1; Kode: "3273081001"; Nama: "Dago Atas"
 * Expected Output: Validasi unik gagal; muncul pesan "Kode kelurahan tersebut sudah terdaftar."
 */
class TC02_07_TambahKelurahanKodeDuplikatTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_07_tambah_kelurahan_kode_duplikat_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $existing = Kelurahan::with('kecamatan')->firstOrFail();
        $kec1 = $existing->kecamatan;

        $this->browse(function (Browser $browser) use ($adm1, $kec1, $existing) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->select('#kecamatan_id', (string) $kec1->id)
                ->pause(400)
                ->typeSlowly('kode_kelurahan', $existing->kode_kelurahan, 120)
                ->pause(400)
                ->typeSlowly('nama_kelurahan', 'Dago Atas', 120)
                ->pause(700)
                ->click('@submit-btn')
                ->waitForText('Kode kelurahan tersebut sudah terdaftar.')
                ->assertSee('Kode kelurahan tersebut sudah terdaftar.')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kelurahan', [
            'nama_kelurahan' => 'Dago Atas',
        ]);
    }
}

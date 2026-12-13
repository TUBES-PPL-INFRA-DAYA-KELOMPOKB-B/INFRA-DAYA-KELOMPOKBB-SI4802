<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-06 [Exception]
 * Prasyarat: ADM1 login; KEC1 tersedia
 * Langkah Pengujian: Tambah kecamatan dengan kode yang sama dengan KEC1
 * Input: Kode: "32.73.08"; Nama: "Coblong Baru"
 * Expected Output: Ditolak; sistem menampilkan pesan kode kecamatan sudah terdaftar
 */
class TC01_06_TambahKecamatanKodeDuplikatTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_06_tambah_kecamatan_kode_duplikat_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $existing = Kecamatan::firstOrFail();

        $this->browse(function (Browser $browser) use ($adm1, $existing) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1000)
                ->typeSlowly('kode_kecamatan', $existing->kode_kecamatan, 120)
                ->pause(500)
                ->typeSlowly('nama_kecamatan', 'Coblong Baru', 120)
                ->pause(700)
                ->click('@submit-btn')
                ->waitForText('Kode kecamatan tersebut sudah terdaftar.')
                ->assertSee('Kode kecamatan tersebut sudah terdaftar.')
                ->pause(1800);
        });

        $this->assertDatabaseMissing('kecamatan', [
            'nama_kecamatan' => 'Coblong Baru',
        ]);
    }
}

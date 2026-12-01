<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-03 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Cari kata kunci tanpa kecocokan
 * Input: "KecamatanXYZ"
 * Expected Output: Pesan data tidak ditemukan; tidak terjadi error sistem
 */
class TC01_03_CariKataKunciTanpaKecocokanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_03_cari_kata_kunci_tanpa_kecocokan_menampilkan_pesan_kosong(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->first();

        $this->browse(function (Browser $browser) use ($adm1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1000)
                ->typeSlowly('search', 'KecamatanXYZ', 120)
                ->pause(600)
                ->press('Cari')
                ->pause(1800)
                ->assertSee('Tidak ada data kecamatan ditemukan.')
                ->assertDontSee('Coblong');
        });
    }
}

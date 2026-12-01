<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-04 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Cari kata kunci tanpa kecocokan data
 * Input: "KelurahanTidakAda"
 * Expected Output: Menampilkan status data tidak ditemukan tanpa memicu error sistem
 */
class TC02_04_CariTanpaKecocokanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_04_cari_kata_kunci_tanpa_kecocokan(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $dago = Kelurahan::where('nama_kelurahan', 'Dago')->first();

        $this->browse(function (Browser $browser) use ($adm1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->typeSlowly('search', 'KelurahanTidakAda', 120)
                ->pause(600)
                ->press('Cari')
                ->pause(1800)
                ->assertSee('Tidak ada data kelurahan ditemukan.')
                ->assertDontSee('Dago');
        });
    }
}

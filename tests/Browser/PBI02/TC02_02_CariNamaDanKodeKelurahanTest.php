<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-02 [Normal]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Cari berdasarkan nama dan kode kelurahan secara terpisah
 * Input: "Dago"; "3273081001"
 * Expected Output: Hanya baris data kelurahan yang sesuai kriteria pencarian yang tampil
 */
class TC02_02_CariNamaDanKodeKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_02_cari_berdasarkan_nama_dan_kode_terpisah(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $dago = Kelurahan::where('nama_kelurahan', 'Dago')->firstOrFail();
        $lebakSiliwangi = Kelurahan::where('nama_kelurahan', 'Lebak Siliwangi')->firstOrFail();

        $this->browse(function (Browser $browser) use ($adm1, $dago, $lebakSiliwangi) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->typeSlowly('search', $dago->nama_kelurahan, 150)
                ->pause(800)
                ->press('Cari')
                ->waitForText($dago->nama_kelurahan)
                ->pause(1500)
                ->assertSee($dago->nama_kelurahan)
                ->assertSee($dago->kode_kelurahan)
                ->assertDontSee($lebakSiliwangi->nama_kelurahan)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->typeSlowly('search', $dago->kode_kelurahan, 150)
                ->pause(800)
                ->press('Cari')
                ->waitForText($dago->nama_kelurahan)
                ->pause(1500)
                ->assertSee($dago->nama_kelurahan)
                ->assertDontSee($lebakSiliwangi->nama_kelurahan)
                ->pause(2000);
        });
    }
}

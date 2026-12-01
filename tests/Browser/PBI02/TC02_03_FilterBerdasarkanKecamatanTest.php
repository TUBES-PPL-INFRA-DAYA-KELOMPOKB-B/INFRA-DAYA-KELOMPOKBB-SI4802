<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-03 [Normal]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Pilih filter berdasarkan Kecamatan KEC1
 * Input: Filter: KEC1 (Coblong)
 * Expected Output: Daftar hanya menampilkan kelurahan yang berada di wilayah Coblong (KEL1 & KEL2)
 */
class TC02_03_FilterBerdasarkanKecamatanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_03_filter_berdasarkan_kecamatan_coblong(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::firstOrCreate([
            'kode_kecamatan' => '32.73.08',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kec2 = Kecamatan::firstOrCreate([
            'kode_kecamatan' => '32.73.15',
            'nama_kecamatan' => 'Sukasari',
        ]);

        Kelurahan::firstOrCreate([
            'kecamatan_id' => $kec1->id,
            'kode_kelurahan' => '3273081001',
            'nama_kelurahan' => 'Dago',
        ]);

        Kelurahan::firstOrCreate([
            'kecamatan_id' => $kec1->id,
            'kode_kelurahan' => '3273081002',
            'nama_kelurahan' => 'Lebak Siliwangi',
        ]);

        Kelurahan::firstOrCreate([
            'kecamatan_id' => $kec2->id,
            'kode_kelurahan' => '3273151001',
            'nama_kelurahan' => 'Isola',
        ]);

        $this->browse(function (Browser $browser) use ($adm1, $kec1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000)
                ->select('select[name="kecamatan_id"]', (string) $kec1->id)
                ->pause(1500)
                ->assertSee('Dago')
                ->assertSee('Lebak Siliwangi')
                ->assertDontSee('Isola')
                ->pause(1500);
        });
    }
}

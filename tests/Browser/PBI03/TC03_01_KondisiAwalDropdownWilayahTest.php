<?php

namespace Tests\Browser\PBI03;

use App\Models\Kecamatan;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-01 [Normal]
 * Prasyarat: W1 login; form lapor terbuka
 * Langkah Pengujian: Periksa kondisi awal elemen dropdown wilayah
 * Input: Sesi W1
 * Expected Output: Dropdown Kecamatan memuat 30 kecamatan; Dropdown Kelurahan berstatus disabled
 */
class TC03_01_KondisiAwalDropdownWilayahTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_01_kondisi_awal_dropdown_kecamatan_30_dan_kelurahan_disabled(): void
    {
        Kecamatan::where('kode_kecamatan', 'LIKE', '%.%')->delete();
        if (Kecamatan::count() < 30) {
            $this->seed(WilayahSeeder::class);
        }
        $this->assertEquals(30, Kecamatan::count());

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($w1) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1200)
                ->assertPresent('#kecamatan_select')
                ->assertDisabled('#kelurahan_id');

            $optionCount = $browser->script("return document.querySelectorAll('#kecamatan_select option[value]:not([value=\"\"])').length;")[0];
            $this->assertEquals(30, $optionCount);

            $browser->pause(2000);
        });
    }
}

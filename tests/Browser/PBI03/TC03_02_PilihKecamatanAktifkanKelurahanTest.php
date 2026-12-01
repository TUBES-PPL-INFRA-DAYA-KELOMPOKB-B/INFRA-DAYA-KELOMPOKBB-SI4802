<?php

namespace Tests\Browser\PBI03;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-02 [Normal]
 * Prasyarat: W1 membuka form lapor
 * Langkah Pengujian: Pilih Kecamatan Coblong pada dropdown pertama
 * Input: Kecamatan Coblong
 * Expected Output: Dropdown Kelurahan aktif; hanya menampilkan kelurahan di Coblong (termasuk Dago & Sekeloa)
 */
class TC03_02_PilihKecamatanAktifkanKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_02_pilih_kecamatan_coblong_memuat_kelurahan_coblong(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $dago = Kelurahan::where('kecamatan_id', $coblong->id)->where('nama_kelurahan', 'Dago')->firstOrFail();
        $sekeloa = Kelurahan::where('kecamatan_id', $coblong->id)->where('nama_kelurahan', 'Sekeloa')->firstOrFail();

        $this->browse(function (Browser $browser) use ($w1, $coblong, $dago, $sekeloa) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1200)
                ->select('#kecamatan_select', (string) $coblong->id)
                ->waitFor("#kelurahan_id option[value='{$dago->id}']", 10)
                ->waitFor("#kelurahan_id option[value='{$sekeloa->id}']", 10)
                ->pause(1000)
                ->assertEnabled('#kelurahan_id')
                ->assertSeeIn('#kelurahan_id', 'Dago')
                ->assertSeeIn('#kelurahan_id', 'Sekeloa')
                ->assertDontSeeIn('#kelurahan_id', 'Malabar')
                ->pause(2000);
        });
    }
}

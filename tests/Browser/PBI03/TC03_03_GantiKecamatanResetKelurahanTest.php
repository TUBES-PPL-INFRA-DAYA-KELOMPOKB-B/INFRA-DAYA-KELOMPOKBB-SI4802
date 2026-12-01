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
 * TC03-03 [Normal]
 * Prasyarat: W1 telah memilih KEC_COBLONG dan KEL_DAGO
 * Langkah Pengujian: Ganti pilihan dropdown kecamatan menjadi KEC_LENGKONG
 * Input: Kecamatan Lengkong
 * Expected Output: Nilai kelurahan direset; dropdown kelurahan memuat daftar baru (termasuk Malabar)
 */
class TC03_03_GantiKecamatanResetKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_03_ganti_kecamatan_ke_lengkong_reset_kelurahan(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $dago = Kelurahan::where('kecamatan_id', $coblong->id)->where('nama_kelurahan', 'Dago')->firstOrFail();

        $lengkong = Kecamatan::where('nama_kecamatan', 'Lengkong')->firstOrFail();
        $malabar = Kelurahan::where('kecamatan_id', $lengkong->id)->where('nama_kelurahan', 'Malabar')->firstOrFail();

        $this->browse(function (Browser $browser) use ($w1, $coblong, $dago, $lengkong, $malabar) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1000)
                ->select('#kecamatan_select', (string) $coblong->id)
                ->waitFor("#kelurahan_id option[value='{$dago->id}']", 10)
                ->pause(700)
                ->select('#kelurahan_id', (string) $dago->id)
                ->pause(1000)
                ->assertSelected('#kelurahan_id', (string) $dago->id)
                ->select('#kecamatan_select', (string) $lengkong->id)
                ->waitFor("#kelurahan_id option[value='{$malabar->id}']", 10)
                ->pause(1000)
                ->assertSelected('#kelurahan_id', '')
                ->assertSeeIn('#kelurahan_id', 'Malabar')
                ->assertDontSeeIn('#kelurahan_id', 'Dago')
                ->pause(1800);
        });
    }
}

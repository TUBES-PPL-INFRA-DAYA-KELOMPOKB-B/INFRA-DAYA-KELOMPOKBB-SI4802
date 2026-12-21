<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-06
 * Jenis       : Exception
 * Skenario    : Pembatalan pengiriman laporan tidak menyebabkan data tersimpan.
 * Test Case   : TC-TK-07
 */
class TC_TK_07_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: pembatalan pengiriman laporan tidak menyimpan data (PBI-11)
    public function test_pembatalan_pengiriman_laporan_tidak_menyimpan_data(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk07.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jembatan Rusak',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $initialCount = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) use ($warga, $kategori) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->type('judul', 'Laporan Yang Hendak Dibatalkan')
                ->pause(1200)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(2000)
                ->clickLink('Batal')
                ->waitForLocation('/warga/laporan-saya')
                ->pause(2500);
        });

        $this->assertEquals($initialCount, LaporanKerusakan::count());
    }
}


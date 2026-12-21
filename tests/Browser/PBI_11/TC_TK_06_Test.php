<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-05
 * Jenis       : Exception
 * Skenario    : Sistem menolak pengiriman laporan yang belum memiliki kelengkapan data.
 * Test Case   : TC-TK-06
 */
class TC_TK_06_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menolak pengiriman laporan data tidak lengkap (PBI-11)
    public function test_sistem_menolak_pengiriman_laporan_data_tidak_lengkap(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk06.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Rusak Ringan',
            'tingkat_keparahan_default' => 'rendah',
            'bobot_prioritas' => 1,
        ]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->click('@submit-btn')
                ->pause(2500)
                ->assertPathIs('/warga/lapor');
        });
    }
}


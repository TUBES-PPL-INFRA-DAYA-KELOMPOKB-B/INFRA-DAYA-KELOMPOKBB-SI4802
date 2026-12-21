<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-07
 * Jenis       : Exception
 * Skenario    : Sistem menangani kegagalan penyimpanan laporan.
 * Test Case   : TC-TK-08
 */
class TC_TK_08_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menangani kegagalan penyimpanan laporan (PBI-11)
    public function test_sistem_menangani_kegagalan_penyimpanan_laporan(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk08.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Saluran Air',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->type('judul', 'Laporan Data Kurang')
                ->pause(1200)
                ->script([
                    "document.getElementById('deskripsi_kondisi').removeAttribute('required');",
                    "document.getElementById('foto_bukti_sebelum').removeAttribute('required');",
                ]);

            $browser->click('@submit-btn')
                ->pause(2500)
                ->assertPathIs('/warga/lapor');
        });
    }
}


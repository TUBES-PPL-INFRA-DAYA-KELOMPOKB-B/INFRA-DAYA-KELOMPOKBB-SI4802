<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-03
 * Jenis       : Normal
 * Skenario    : Nilai tingkat keparahan default tetap tersedia ketika Warga memilih kategori infrastruktur yang berbeda.
 * Test Case   : TC-TK-04
 */
class TC_TK_04_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: tingkat keparahan default tetap tersedia saat memilih kategori berbeda (PBI-11)
    public function test_tingkat_keparahan_default_tetap_tersedia_saat_memilih_kategori_berbeda(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk04.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kat1 = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Rusak Berat',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $kat2 = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Lampu PJU Mati',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $this->browse(function (Browser $browser) use ($warga, $kat1, $kat2) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->select('kategori_id', (string) $kat1->id)
                ->pause(2000)
                ->assertSelected('kategori_id', (string) $kat1->id)
                ->assertSee('Jalan Rusak Berat (Prioritas Tinggi)')
                ->select('kategori_id', (string) $kat2->id)
                ->pause(2000)
                ->assertSelected('kategori_id', (string) $kat2->id)
                ->assertSee('Lampu PJU Mati (Prioritas Sedang)')
                ->pause(2000);
        });
    }
}


<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-01
 * Jenis       : Normal
 * Skenario    : Sistem menampilkan formulir laporan beserta nilai tingkat keparahan default.
 * Test Case   : TC-TK-02
 */
class TC_TK_02_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menampilkan tingkat keparahan default pada dropdown kategori (PBI-11)
    public function test_sistem_menampilkan_tingkat_keparahan_default_pada_dropdown_kategori(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk02.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategoriKritis = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jembatan Ambruk',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        $kategoriRendah = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Coretan Dinding Fasilitas',
            'tingkat_keparahan_default' => 'rendah',
            'bobot_prioritas' => 1,
        ]);

        $this->browse(function (Browser $browser) use ($warga, $kategoriKritis, $kategoriRendah) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->assertSee('Jembatan Ambruk (Prioritas Kritis)')
                ->assertSee('Coretan Dinding Fasilitas (Prioritas Rendah)')
                ->pause(2500);
        });
    }
}


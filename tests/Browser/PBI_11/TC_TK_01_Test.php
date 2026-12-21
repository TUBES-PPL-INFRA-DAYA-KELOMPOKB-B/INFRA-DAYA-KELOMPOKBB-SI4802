<?php

namespace Tests\Browser\PBI_11;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-01
 * Jenis       : Normal
 * Skenario    : Sistem menampilkan formulir laporan beserta nilai tingkat keparahan default.
 * Test Case   : TC-TK-01
 */
class TC_TK_01_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menampilkan formulir pelaporan warga (PBI-11)
    public function test_sistem_menampilkan_formulir_pelaporan_warga(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk01.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->assertSee('Lapor Kerusakan Infrastruktur')
                ->assertSee('Rincian Masalah & Kategori')
                ->assertPresent('#judul')
                ->assertPresent('#kategori_id')
                ->pause(2500);
        });
    }
}


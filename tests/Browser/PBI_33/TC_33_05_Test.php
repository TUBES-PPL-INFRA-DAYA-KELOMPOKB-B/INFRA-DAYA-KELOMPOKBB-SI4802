<?php

namespace Tests\Browser\PBI_33;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-33.5
 * Jenis       : Exception
 * Skenario    : Warga/Petugas membuka halaman target -> HTTP 403.
 * Test Case   : TC-33-05
 */
class TC_33_05_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga dan petugas ditolak 403 akses halaman target (PBI-33)
    public function test_warga_dan_petugas_ditolak_403_akses_halaman_target(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.3305.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3305.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga, $petugas) {
            $browser->loginAs($warga)
                ->visit(route('sla.standar.index'))
                ->waitForText('403', 10)
                ->pause(1000)
                ->assertSee('403');

            $browser->loginAs($petugas)
                ->visit(route('sla.standar.index'))
                ->waitForText('403', 10)
                ->pause(1000)
                ->assertSee('403');
        });
    }
}


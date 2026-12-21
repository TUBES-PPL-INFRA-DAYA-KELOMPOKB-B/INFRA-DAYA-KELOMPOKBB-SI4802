<?php

namespace Tests\Browser\PBI_31;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-31.6 (RBAC)
 * Jenis       : Exception
 * Skenario    : Warga dan Petugas ditolak HTTP 403 saat mengakses Dashboard SLA.
 * Test Case   : TC-31-06
 */
class TC_31_06_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga dan petugas ditolak 403 saat akses dashboard sla (PBI-31)
    public function test_warga_dan_petugas_ditolak_403_saat_akses_dashboard_sla(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.3106.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3106.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga, $petugas) {
            $browser->loginAs($warga)
                ->visit(route('sla.index'))
                ->waitForText('403', 10)
                ->pause(1000)
                ->assertSee('403');

            $browser->loginAs($petugas)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('403', 10)
                ->pause(1000)
                ->assertSee('403');
        });
    }
}


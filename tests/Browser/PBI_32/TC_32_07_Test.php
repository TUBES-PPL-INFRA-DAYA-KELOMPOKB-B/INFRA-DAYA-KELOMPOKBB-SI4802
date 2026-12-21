<?php

namespace Tests\Browser\PBI_32;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-32.7 (RBAC)
 * Jenis       : Exception
 * Skenario    : Warga dan Petugas ditolak HTTP 403 saat mengakses Dashboard SLA / Tabel Tugas Terlambat.
 * Test Case   : TC-32-07
 */
class TC_32_07_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga dan petugas ditolak 403 akses tabel tugas terlambat (PBI-32)
    public function test_warga_dan_petugas_ditolak_403_akses_tabel_tugas_terlambat(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.3207.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3207.'.uniqid().'@dsdabm.bandung.go.id',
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
                ->visit(route('sla.index'))
                ->waitForText('403', 10)
                ->pause(1000)
                ->assertSee('403');
        });
    }
}


<?php

namespace Tests\Browser\PBI_32;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-32.6
 * Jenis       : Exception
 * Skenario    : Tidak ada laporan terlambat -> sistem menampilkan pesan "Tidak ada laporan terlambat".
 * Test Case   : TC-32-06
 */
class TC_32_06_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: tidak ada laporan terlambat menampilkan pesan kosong (PBI-32)
    public function test_tidak_ada_laporan_terlambat_menampilkan_pesan_kosong(): void
    {
        $pimpinan = User::factory()->create([
            'email' => 'pimpinan.3206.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($pimpinan) {
            $browser->loginAs($pimpinan)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('Tidak ada laporan terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-jumlah-terlambat', '0')
                ->assertSeeIn('@tugas-terlambat-empty', 'Tidak ada laporan terlambat')
                ->pause(1200);
        });
    }
}


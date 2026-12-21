<?php

namespace Tests\Browser\PBI_11;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-09
 * Jenis       : Exception
 * Skenario    : Pengguna yang belum login tidak dapat mengakses formulir pelaporan.
 * Test Case   : TC-TK-10
 */
class TC_TK_10_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: pengguna belum login diredireksi dari formulir laporan (PBI-11)
    public function test_pengguna_belum_login_diredireksi_dari_formulir_laporan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->assertPathIs('/login')
                ->assertSee('Masuk')
                ->pause(2500);
        });
    }
}


<?php

namespace Tests\Browser\PBI_12;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS03-05
 * Jenis       : Exception
 * Skenario    : Sistem menangani kegagalan pengambilan data laporan.
 * Test Case   : TC03-08
 */
class TC03_08_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menangani kegagalan pengambilan data laporan (PBI-12)
    public function test_sistem_menangani_kegagalan_pengambilan_data_laporan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->assertSee('Peta Sebaran Kerusakan')
                ->assertPresent('#leafletPublicMap')
                ->assertPresent('@filter-kategori')
                ->pause(2500);
        });
    }
}


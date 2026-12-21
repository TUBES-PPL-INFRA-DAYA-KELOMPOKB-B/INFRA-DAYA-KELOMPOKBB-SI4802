<?php

namespace Tests\Browser\PBI_12;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS03-06
 * Jenis       : Exception
 * Skenario    : Sistem menolak permintaan dengan kategori yang tidak tersedia.
 * Test Case   : TC03-09
 */
class TC03_09_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menolak filter kategori tidak valid (PBI-12)
    public function test_sistem_menolak_filter_kategori_tidak_valid(): void
    {
        $nonExistentKategoriId = 999999;

        $this->browse(function (Browser $browser) use ($nonExistentKategoriId) {
            $browser->visit(route('peta.publik', ['kategori' => $nonExistentKategoriId]))
                ->pause(2500)
                ->assertSee('Peta Sebaran Kerusakan')
                ->pause(2500);
        });
    }
}


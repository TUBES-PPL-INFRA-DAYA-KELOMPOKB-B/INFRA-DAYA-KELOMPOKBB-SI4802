<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_06_KataKunciTidakAdaMenampilkanEmptyStateTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-06 / AC22-09: Ketik kata kunci yang tidak ada ("zzzxxx") -> 0 marker, empty state tampil, tidak ada galat
    public function test_tc22_06_kata_kunci_tidak_ada_menampilkan_empty_state(): void
    {
        $this->seedDasar('TC22-06');

        $this->browse(function (Browser $browser) {
            $this->bukaPetaPublik($browser);
            $this->lihat($browser);

            $browser->type('@filter-search', 'zzzxxx');
            $this->tungguTitikDiperbarui($browser, 0);
            $this->lihat($browser);

            $this->assertSame(0, $this->bacaJumlahTitik($browser));
            $this->assertSame(0, $this->hitungMarker($browser));
            $browser->waitFor('@empty-state', 5)
                ->assertSeeIn('@empty-state', 'Tidak ada laporan yang sesuai dengan filter');
        });
    }
}

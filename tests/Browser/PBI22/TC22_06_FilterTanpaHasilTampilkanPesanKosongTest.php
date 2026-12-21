<?php

namespace Tests\Browser\PBI22;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_06_FilterTanpaHasilTampilkanPesanKosongTest extends DuskTestCase
{
    // TC22-06 / AC22-09: Filter kata kunci yang tidak cocok mengosongkan marker dan menampilkan pesan kosong tanpa galat
    public function test_tc22_06_filter_tanpa_hasil_tampilkan_pesan_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 2: Mengisi kata kunci yang tidak cocok dengan laporan manapun (zzzxxx)');
            $browser->typeSlowly('@filter-search', 'zzzxxx_tidak_cocok_'.uniqid(), 40)
                ->pause(600)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 3: Memverifikasi marker kosong, jumlah titik 0, dan pesan empty state tampil');
            $browser->waitForTextIn('@marker-count', 'Menampilkan 0 titik infrastruktur', 10)
                ->waitFor('@empty-state', 5)
                ->assertVisible('@empty-state')
                ->assertSeeIn('@empty-state', 'Tidak ada laporan yang sesuai dengan filter')
                ->assertMissing('#leafletPublicMap .custom-leaflet-marker');
        });
    }
}

<?php

namespace Tests\Browser\PBI23;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_ANON_03_ValidasiGagalSaatKolomWajibKosongTest extends DuskTestCase
{
    /**
     * TC-ANON-03 (Exception):
     * GUEST1 menekan tombol "Kirim Laporan" tanpa mengisi deskripsi, lokasi, dan foto bukti.
     */
    public function test_tc_anon_03_validasi_gagal_saat_kolom_wajib_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->step('TC-ANON-03: Guest membuka form dan langsung klik Kirim tanpa mengisi kolom wajib')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->script("document.querySelector('form').noValidate = true;");

            $browser->click('@submit-btn')
                ->waitForText('wajib', 5)
                ->assertPathIs('/warga/lapor')
                ->success('TC-ANON-03 SELESAI: Pesan error validasi kolom wajib ditampilkan.');
        });
    }
}

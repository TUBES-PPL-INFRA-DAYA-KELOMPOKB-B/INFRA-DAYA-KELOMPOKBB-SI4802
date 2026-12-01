<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-01 (Normal)
 * Skenario : ADM1 telah login, Buka halaman Daftar Aduan.
 * Masukan  : ADM1
 * Ekspektasi: Sistem menampilkan daftar laporan yang tersedia.
 */
class TC15_01Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->assertSee('Daftar Aduan Kerusakan Infrastruktur')
                ->pause(2000)
                ->assertSee($this->lap1->nomor_tiket)
                ->pause(2000)
                ->assertSee($this->lap2->nomor_tiket)
                ->pause(2000);
        });
    }
}

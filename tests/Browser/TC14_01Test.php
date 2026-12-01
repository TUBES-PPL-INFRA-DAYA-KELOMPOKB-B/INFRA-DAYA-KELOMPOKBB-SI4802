<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-01 (Normal)
 * Skenario : ADM1 telah login dan terdapat laporan baru, Buka detail laporan yang berstatus Menunggu Verifikasi.
 * Masukan  : LAP1
 * Ekspektasi: Sistem menampilkan detail laporan dan bukti kerusakan.
 */
class TC14_01Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->assertSee($this->lap1->nomor_tiket)
                ->pause(2000)
                ->assertSee($this->lap1->judul)
                ->pause(2000)
                ->assertSee($this->lap1->warga->name)
                ->assertSee('Foto Bukti Fisik Kerusakan')
                ->assertSee('Titik Lokasi Kerusakan')
                ->assertSee('Menunggu Verifikasi')
                ->pause(2000);
        });
    }
}

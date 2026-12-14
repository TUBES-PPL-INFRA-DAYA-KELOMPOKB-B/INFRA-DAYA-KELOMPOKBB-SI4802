<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-03 (Exception)
 * Skenario : ADM1 login, Cari laporan menggunakan kata kunci yang tidak tersedia.
 * Masukan  : KEY_INVALID
 * Ekspektasi: Sistem menampilkan pesan data laporan tidak ditemukan.
 */
class TC13_03Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->type('search', 'KEY_INVALID_99999')
                ->pause(2000)
                ->press('Terapkan Filter')
                ->pause(2000)
                ->waitForText('Data laporan tidak ditemukan')
                ->assertSee('Data laporan tidak ditemukan')
                ->assertDontSee('INFRA-001')
                ->assertDontSee('INFRA-002')
                ->pause(2000);
        });
    }
}

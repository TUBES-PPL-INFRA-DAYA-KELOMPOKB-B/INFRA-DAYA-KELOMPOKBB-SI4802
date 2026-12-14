<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-09 (Exception)
 * Skenario : ADM1 login, Terapkan filter yang tidak memiliki hasil.
 * Masukan  : FILTER_KOSONG (misal status 'ditolak' yang tidak ada datanya)
 * Ekspektasi: Sistem menampilkan pesan bahwa data laporan tidak ditemukan.
 */
class TC13_09Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_09(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->select('status', 'ditolak')
                ->pause(2000)
                ->press('Terapkan Filter')
                ->pause(2000)
                ->waitForText('Data laporan tidak ditemukan')
                ->assertSee('Data laporan tidak ditemukan')
                ->assertSee('Reset Filter')
                ->assertDontSee('INFRA-001')
                ->assertDontSee('INFRA-002')
                ->pause(2000);
        });
    }
}

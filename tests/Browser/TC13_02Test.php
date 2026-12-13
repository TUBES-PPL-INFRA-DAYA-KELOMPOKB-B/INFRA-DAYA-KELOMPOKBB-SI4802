<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-02 (Normal)
 * Skenario : ADM1 login dan data tersedia, Cari laporan berdasarkan nomor tiket.
 * Masukan  : KEY_VALID: INFRA-001
 * Ekspektasi: Sistem menampilkan laporan dengan nomor tiket yang sesuai.
 */
class TC13_02Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->type('search', 'INFRA-001')
                ->pause(2000)
                ->press('Terapkan Filter')
                ->pause(2000)
                ->waitForText('INFRA-001')
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002')
                ->pause(2000);
        });
    }
}

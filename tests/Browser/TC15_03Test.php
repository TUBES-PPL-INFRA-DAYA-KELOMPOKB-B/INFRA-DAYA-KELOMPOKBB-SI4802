<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-03 (Normal)
 * Skenario : ADM1 membuka detail laporan, Pilih tingkat prioritas Rendah.
 * Masukan  : PRIORITAS_RENDAH
 * Ekspektasi: Sistem menerima pilihan prioritas Rendah.
 */
class TC15_03Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->select('@select-update-prioritas', 'rendah')
                ->pause(2000)
                ->assertSelected('@select-update-prioritas', 'rendah')
                ->pause(2000);
        });
    }
}

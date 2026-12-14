<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-05 (Normal)
 * Skenario : ADM1 membuka detail laporan, Pilih tingkat prioritas Tinggi.
 * Masukan  : PRIORITAS_TINGGI
 * Ekspektasi: Sistem menerima pilihan prioritas Tinggi.
 */
class TC15_05Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_05(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->select('@select-update-prioritas', 'tinggi')
                ->pause(2000)
                ->assertSelected('@select-update-prioritas', 'tinggi')
                ->pause(2000);
        });
    }
}

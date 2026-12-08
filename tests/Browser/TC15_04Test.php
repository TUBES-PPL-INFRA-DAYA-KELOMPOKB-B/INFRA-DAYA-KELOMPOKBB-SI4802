<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-04 (Normal)
 * Skenario : ADM1 membuka detail laporan, Pilih tingkat prioritas Sedang.
 * Masukan  : PRIORITAS_SEDANG
 * Ekspektasi: Sistem menerima pilihan prioritas Sedang.
 */
class TC15_04Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_04(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->select('@select-update-prioritas', 'sedang')
                ->pause(2000)
                ->assertSelected('@select-update-prioritas', 'sedang')
                ->pause(2000);
        });
    }
}

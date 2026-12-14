<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-02 (Normal)
 * Skenario : ADM1 login dan data tersedia, Pilih laporan untuk ditetapkan prioritasnya.
 * Masukan  : LAP1
 * Ekspektasi: Sistem menampilkan detail laporan yang dipilih.
 */
class TC15_02Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->assertSee($this->lap1->nomor_tiket)
                ->pause(2000)
                ->assertSee($this->lap1->judul)
                ->pause(2000)
                ->assertSee('Tingkat Prioritas')
                ->assertPresent('@select-update-prioritas')
                ->assertPresent('@btn-simpan-prioritas')
                ->pause(2000);
        });
    }
}

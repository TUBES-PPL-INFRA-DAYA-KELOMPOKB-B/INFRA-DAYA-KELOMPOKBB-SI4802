<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-03 (Normal)
 * Skenario : ADM1 login dan dialog konfirmasi penerimaan tampil, Konfirmasi tindakan penerimaan laporan.
 * Masukan  : LAP1
 * Ekspektasi: Status laporan berubah menjadi Diproses.
 */
class TC14_03Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->press('Terima Aduan')
                ->pause(2000)
                ->waitForDialog()
                ->pause(2000)
                ->acceptDialog()
                ->waitForText('berhasil disetujui')
                ->pause(2000)
                ->assertSee('Diproses')
                ->assertSee("Laporan {$this->lap1->nomor_tiket} berhasil disetujui dan dialihkan ke status Diproses.")
                ->pause(2000);

            $this->assertEquals('diproses', $this->lap1->fresh()->status);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-02 (Normal)
 * Skenario : ADM1 login dan laporan valid tersedia, Periksa detail laporan kemudian pilih Terima Aduan.
 * Masukan  : LAP1
 * Ekspektasi: Sistem menampilkan konfirmasi penerimaan laporan.
 */
class TC14_02Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->assertSee('Terima Aduan')
                ->pause(2000)
                ->press('Terima Aduan')
                ->pause(2000)
                ->waitForDialog()
                ->assertDialogOpened("Apakah Anda yakin menerima dan menyetujui laporan {$this->lap1->nomor_tiket}?")
                ->pause(2000)
                ->dismissDialog()
                ->pause(2000);
        });
    }
}

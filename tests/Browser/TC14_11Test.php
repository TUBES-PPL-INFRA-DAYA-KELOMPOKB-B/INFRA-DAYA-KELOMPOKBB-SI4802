<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-11 (Exception)
 * Skenario : ADM1 login dan dialog konfirmasi tampil, Batalkan tindakan sebelum konfirmasi disimpan.
 * Masukan  : LAP1
 * Ekspektasi: Sistem tidak mengubah status laporan.
 */
class TC14_11Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_11(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-011', 'Laporan Uji Batal Konfirmasi');

        $this->browse(function (Browser $browser) use ($lap) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $lap->id))
                ->pause(2000)
                ->press('Terima Aduan')
                ->pause(2000)
                ->waitForDialog()
                ->pause(2000)
                ->dismissDialog() // Batalkan konfirmasi
                ->pause(2000)
                ->assertSee('Menunggu Verifikasi')
                ->assertPathIs("/admin/verifikasi/{$lap->id}")
                ->pause(2000);

            $this->assertEquals('menunggu_verifikasi', $lap->fresh()->status);
        });
    }
}

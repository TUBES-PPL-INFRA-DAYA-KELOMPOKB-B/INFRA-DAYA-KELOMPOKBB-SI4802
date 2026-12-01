<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-06 (Exception)
 * Skenario : ADM1 login dan form penolakan tampil, Konfirmasi penolakan tanpa mengisi alasan.
 * Masukan  : REASON_EMPTY
 * Ekspektasi: Sistem menolak proses dan meminta Admin mengisi alasan penolakan.
 */
class TC14_06Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_06(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-006', 'Laporan Uji Alasan Kosong');

        $this->browse(function (Browser $browser) use ($lap) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $lap->id))
                ->pause(2000)
                // Hapus validasi sisi browser untuk menguji validasi server
                ->script("document.getElementById('alasan_penolakan').removeAttribute('required'); document.getElementById('alasan_penolakan').value = '';");

            $browser->press('Tolak Aduan')
                ->pause(2000)
                ->waitForDialog()
                ->pause(2000)
                ->acceptDialog()
                ->waitForText('Alasan penolakan wajib diisi')
                ->pause(2000)
                ->assertSee('Alasan penolakan wajib diisi')
                ->pause(2000);

            $this->assertEquals('menunggu_verifikasi', $lap->fresh()->status);
        });
    }
}

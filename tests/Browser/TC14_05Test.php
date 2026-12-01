<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-05 (Normal)
 * Skenario : ADM1 login dan form alasan penolakan tampil, Isi alasan penolakan dan konfirmasi tindakan.
 * Masukan  : REASON_VALID
 * Ekspektasi: Sistem menyimpan alasan penolakan dan mengubah status menjadi Ditolak.
 */
class TC14_05Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_05(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-005', 'Laporan Uji Tolak Valid');

        $this->browse(function (Browser $browser) use ($lap) {
            $alasan = 'Foto bukti fisik tidak memperlihatkan kerusakan infrastruktur publik di wilayah ini.';

            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $lap->id))
                ->pause(2000)
                ->type('alasan_penolakan', $alasan)
                ->pause(2000)
                ->press('Tolak Aduan')
                ->pause(2000)
                ->waitForDialog()
                ->pause(2000)
                ->acceptDialog()
                ->waitForLocation('/admin/verifikasi')
                ->pause(2000)
                ->assertSee('berhasil ditolak')
                ->pause(2000);

            $this->assertEquals('ditolak', $lap->fresh()->status);
            $this->assertEquals($alasan, $lap->fresh()->alasan_penolakan);
        });
    }
}

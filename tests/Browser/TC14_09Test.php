<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-09 (Normal)
 * Skenario : ADM1 login dan laporan tersedia, Tolak laporan dengan koordinat lokasi tidak sesuai.
 * Masukan  : LAP4 + REASON_VALID
 * Ekspektasi: Sistem menyimpan laporan dengan status Ditolak dan alasan penolakan.
 */
class TC14_09Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_09(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-009', 'Laporan Koordinat Tidak Sesuai');
        $alasan = 'Koordinat GPS yang tercantum berada di luar batas administratif Kota Bandung.';

        $this->browse(function (Browser $browser) use ($lap, $alasan) {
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

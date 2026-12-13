<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-10 (Normal)
 * Skenario : ADM1 login dan laporan tersedia, Tolak laporan yang terindikasi palsu atau spam.
 * Masukan  : LAP5 + REASON_VALID
 * Ekspektasi: Sistem mengubah status laporan menjadi Ditolak dan menyimpan alasan penolakan.
 */
class TC14_10Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_10(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-010', 'Laporan Terindikasi Spam');
        $alasan = 'Laporan terindikasi spam fiktif berulang dengan data teks yang tidak koheren.';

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

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-08 (Normal)
 * Skenario : ADM1 login dan laporan tersedia, Tolak laporan dengan kategori tidak sesuai.
 * Masukan  : LAP3 + REASON_VALID
 * Ekspektasi: Sistem menyimpan laporan dengan status Ditolak dan alasan penolakan.
 */
class TC14_08Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_08(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-008', 'Laporan Kategori Tidak Sesuai');
        $alasan = 'Kategori yang diajukan bukan kewenangan dinas DSDABM (termasuk ranah PLN).';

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

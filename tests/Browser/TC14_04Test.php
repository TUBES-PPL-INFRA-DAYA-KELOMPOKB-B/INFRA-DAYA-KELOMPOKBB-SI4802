<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-04 (Normal)
 * Skenario : ADM1 login dan laporan tidak valid tersedia, Pilih Tolak Aduan pada laporan.
 * Masukan  : LAP2
 * Ekspektasi: Sistem menampilkan form alasan penolakan.
 */
class TC14_04Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_04(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-004', 'Laporan Indikasi Tidak Valid');

        $this->browse(function (Browser $browser) use ($lap) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $lap->id))
                ->pause(2000)
                ->assertSee('Tolak Aduan')
                ->pause(2000)
                ->assertSee('Alasan Penolakan')
                ->assertPresent('@textarea-alasan')
                ->assertPresent('@btn-tolak')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-13 (Exception)
 * Skenario : ADM1 login dan laporan sudah Diproses, Mencoba melakukan aksi Terima/Tolak kembali.
 * Masukan  : LAP6 (status diproses)
 * Ekspektasi: Sistem menolak perubahan karena laporan sudah diverifikasi.
 */
class TC14_13Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_13(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-013', 'Laporan Sudah Diproses', 'diproses');

        $this->browse(function (Browser $browser) use ($lap) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $lap->id))
                ->pause(2000)
                ->assertSee('Laporan Telah Diverifikasi')
                ->pause(2000)
                ->assertDontSee('@btn-setujui')
                ->assertDontSee('@btn-tolak')
                ->pause(2000);
        });
    }
}

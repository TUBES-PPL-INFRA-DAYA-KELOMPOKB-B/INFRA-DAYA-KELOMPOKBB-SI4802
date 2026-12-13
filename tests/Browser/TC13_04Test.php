<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-04 (Normal)
 * Skenario : ADM1 login dan data tersedia, Pilih filter berdasarkan status laporan.
 * Masukan  : FILTER_STATUS
 * Ekspektasi: Sistem hanya menampilkan laporan dengan status Menunggu Verifikasi.
 */
class TC13_04Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_04(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->select('status', 'menunggu_verifikasi')
                ->pause(2000)
                ->press('Terapkan Filter')
                ->pause(2000)
                ->waitForText('INFRA-001')
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-05 (Normal)
 * Skenario : ADM1 login dan data tersedia, Pilih filter berdasarkan kategori infrastruktur.
 * Masukan  : FILTER_KATEGORI: Jalan
 * Ekspektasi: Sistem hanya menampilkan laporan dengan kategori Jalan.
 */
class TC13_05Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_05(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->select('kategori_id', (string) $this->kategoriJalan->id)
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

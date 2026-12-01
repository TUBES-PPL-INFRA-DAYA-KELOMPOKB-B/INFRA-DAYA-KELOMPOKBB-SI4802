<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-06 (Normal)
 * Skenario : ADM1 login dan data tersedia, Pilih filter berdasarkan kecamatan.
 * Masukan  : FILTER_KECAMATAN: Coblong
 * Ekspektasi: Sistem hanya menampilkan laporan yang berasal dari Kecamatan Coblong.
 */
class TC13_06Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_06(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->select('kecamatan_id', (string) $this->kecamatanCoblong->id)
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

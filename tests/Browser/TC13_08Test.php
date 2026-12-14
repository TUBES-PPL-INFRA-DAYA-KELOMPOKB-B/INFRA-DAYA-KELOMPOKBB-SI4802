<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-08 (Normal)
 * Skenario : ADM1 login dan data tersedia, Terapkan beberapa filter secara bersamaan.
 * Masukan  : Status Menunggu Verifikasi + Kecamatan Coblong
 * Ekspektasi: Sistem menampilkan laporan yang memenuhi kedua kriteria.
 */
class TC13_08Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_08(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->select('status', 'menunggu_verifikasi')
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

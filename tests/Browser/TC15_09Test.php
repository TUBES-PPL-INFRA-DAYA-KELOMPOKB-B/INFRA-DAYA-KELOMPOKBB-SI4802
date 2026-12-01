<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-09 (Normal)
 * Skenario : ADM1 login dan laporan masih aktif, Ubah prioritas laporan yang sudah memiliki nilai.
 * Masukan  : LAP2 + PRIORITAS_RENDAH
 * Ekspektasi: Sistem memperbarui tingkat prioritas sesuai pilihan terbaru.
 */
class TC15_09Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_09(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap2->id))
                ->pause(2000)
                ->select('@select-update-prioritas', 'rendah')
                ->pause(2000)
                ->press('@btn-simpan-prioritas')
                ->pause(2000)
                ->waitForLocation('/admin/verifikasi/' . $this->lap2->id)
                ->pause(2000)
                ->assertSee('berhasil diperbarui')
                ->assertSee('Rendah')
                ->pause(2000);

            $this->assertDatabaseHas('laporan_kerusakan', [
                'id' => $this->lap2->id,
                'prioritas' => 'rendah',
            ]);
        });
    }
}

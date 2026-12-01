<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-06 (Normal)
 * Skenario : ADM1 telah memilih prioritas, Tekan tombol Simpan Prioritas.
 * Masukan  : LAP1 + PRIORITAS_TINGGI
 * Ekspektasi: Sistem menyimpan tingkat prioritas Tinggi ke database.
 */
class TC15_06Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_06(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->select('@select-update-prioritas', 'tinggi')
                ->pause(2000)
                ->press('@btn-simpan-prioritas')
                ->pause(2000)
                ->waitForLocation('/admin/verifikasi/' . $this->lap1->id)
                ->pause(2000)
                ->assertSee('berhasil diperbarui')
                ->assertSee('Tinggi')
                ->pause(2000);

            $this->assertDatabaseHas('laporan_kerusakan', [
                'id' => $this->lap1->id,
                'prioritas' => 'tinggi',
            ]);
        });
    }
}

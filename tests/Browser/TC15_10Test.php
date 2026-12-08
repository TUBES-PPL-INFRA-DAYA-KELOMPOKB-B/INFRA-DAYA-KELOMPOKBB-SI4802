<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-10 (Exception)
 * Skenario : ADM1 login, Coba mengubah prioritas laporan yang sudah selesai.
 * Masukan  : LAP3
 * Ekspektasi: Sistem menolak perubahan prioritas.
 */
class TC15_10Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_10(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap3->id))
                ->pause(2000)
                ->assertSee('Laporan Telah Diverifikasi')
                ->pause(2000)
                ->assertDontSee('Perbarui Skala Prioritas')
                ->assertMissing('@btn-simpan-prioritas')
                ->pause(2000);

            // Coba kirim request perubahan prioritas ke backend untuk laporan berstatus selesai
            $browser->script("
                let form = document.createElement('form');
                form.method = 'POST';
                form.action = '" . route('admin.verifikasi.prioritas', $this->lap3->id) . "';
                form.innerHTML = `
                    <input type='hidden' name='_token' value='` + document.querySelector('meta[name=\"csrf-token\"]').content + `'>
                    <input type='hidden' name='_method' value='PATCH'>
                    <input type='hidden' name='prioritas' value='tinggi'>
                `;
                document.body.appendChild(form);
                form.submit();
            ");

            $browser->pause(2000)
                ->waitForText('Laporan yang sudah berstatus Selesai atau Ditolak tidak dapat diubah prioritasnya.')
                ->pause(2000)
                ->assertSee('Laporan yang sudah berstatus Selesai atau Ditolak tidak dapat diubah prioritasnya.')
                ->pause(2000);
        });
    }
}

<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-07 (Exception)
 * Skenario : ADM1 login, Simpan tanpa memilih tingkat prioritas.
 * Masukan  : PRIORITAS_KOSONG
 * Ekspektasi: Sistem menolak penyimpanan dan menampilkan pesan validasi.
 */
class TC15_07Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_07(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->script("
                    let sel = document.querySelector('[dusk=\"select-update-prioritas\"]');
                    sel.removeAttribute('required');
                    sel.value = '';
                ");

            $browser->pause(2000)
                ->press('@btn-simpan-prioritas')
                ->pause(2000)
                ->waitForText('Tingkat prioritas penanganan wajib dipilih.')
                ->pause(2000)
                ->assertSee('Tingkat prioritas penanganan wajib dipilih.')
                ->pause(2000);
        });
    }
}

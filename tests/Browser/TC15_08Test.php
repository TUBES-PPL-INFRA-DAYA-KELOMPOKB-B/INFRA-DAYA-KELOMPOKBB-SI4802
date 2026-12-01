<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-08 (Exception)
 * Skenario : ADM1 login, Kirim nilai prioritas yang tidak valid.
 * Masukan  : PRIORITAS_INVALID
 * Ekspektasi: Sistem menolak nilai prioritas tersebut.
 */
class TC15_08Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_08(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->script("
                    let sel = document.querySelector('[dusk=\"select-update-prioritas\"]');
                    let opt = document.createElement('option');
                    opt.value = 'invalid_prioritas';
                    opt.text = 'Invalid';
                    sel.appendChild(opt);
                    sel.value = 'invalid_prioritas';
                ");

            $browser->pause(2000)
                ->press('@btn-simpan-prioritas')
                ->pause(2000)
                ->waitForText('Prioritas harus salah satu dari: rendah, sedang, atau tinggi.')
                ->pause(2000)
                ->assertSee('Prioritas harus salah satu dari: rendah, sedang, atau tinggi.')
                ->pause(2000);
        });
    }
}

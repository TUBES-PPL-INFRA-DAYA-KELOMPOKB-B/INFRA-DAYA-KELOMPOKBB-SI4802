<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC14-14 (Exception)
 * Skenario : ADM1 login dan database mengalami gangguan, Konfirmasi penerimaan atau penolakan ketika database tidak tersedia.
 * Masukan  : DB_ERROR
 * Ekspektasi: Sistem menampilkan pesan kegagalan dan status laporan tidak berubah.
 */
class TC14_14Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC14_14(): void
    {
        $lap = $this->createLaporanBaru('INFRA-TEST-014', 'Laporan Uji Database Error');

        $this->browse(function (Browser $browser) use ($lap) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $lap->id))
                ->pause(2000)
                ->script("let form = document.querySelector('form[action*=\"setujui\"]'); let input = document.createElement('input'); input.type='hidden'; input.name='simulate_db_error'; input.value='1'; form.appendChild(input);");

            $browser->press('Terima Aduan')
                ->pause(2000)
                ->waitForDialog()
                ->pause(2000)
                ->acceptDialog()
                ->waitForText('Gangguan koneksi database')
                ->pause(2000)
                ->assertSee('Gagal memproses verifikasi: Gangguan koneksi database.')
                ->pause(2000);

            $this->assertEquals('menunggu_verifikasi', $lap->fresh()->status);
        });
    }
}

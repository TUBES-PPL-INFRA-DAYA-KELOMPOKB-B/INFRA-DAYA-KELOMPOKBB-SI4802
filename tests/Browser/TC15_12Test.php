<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC15-12 (Exception)
 * Skenario : ADM1 login; database tidak tersedia, Simpan prioritas ketika koneksi database mengalami gangguan.
 * Masukan  : Simulasi database error
 * Ekspektasi: Sistem menampilkan pesan kegagalan penyimpanan tanpa mengubah data prioritas sebelumnya.
 */
class TC15_12Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC15_12(): void
    {
        $this->browse(function (Browser $browser) {
            $prioritasAwal = $this->lap1->prioritas;

            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.show', $this->lap1->id))
                ->pause(2000)
                ->select('@select-update-prioritas', 'tinggi')
                ->pause(2000)
                ->script("
                    let form = document.querySelector('form[action*=\"prioritas\"]');
                    let input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'simulate_db_error';
                    input.value = '1';
                    form.appendChild(input);
                ");

            $browser->pause(2000)
                ->press('@btn-simpan-prioritas')
                ->pause(2000)
                ->waitForText('Gagal memperbarui prioritas: Gangguan koneksi database.')
                ->pause(2000)
                ->assertSee('Gagal memperbarui prioritas: Gangguan koneksi database.')
                ->pause(2000);

            $this->assertDatabaseHas('laporan_kerusakan', [
                'id' => $this->lap1->id,
                'prioritas' => $prioritasAwal,
            ]);
        });
    }
}

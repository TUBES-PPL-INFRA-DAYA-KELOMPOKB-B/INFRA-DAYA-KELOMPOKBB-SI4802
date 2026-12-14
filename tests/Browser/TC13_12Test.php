<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-12 (Exception)
 * Skenario : ADM1 login; database tidak tersedia, Buka halaman Daftar Aduan ketika koneksi database mengalami gangguan.
 * Masukan  : Simulasi database error
 * Ekspektasi: Sistem menampilkan pesan kegagalan pemuatan data tanpa menampilkan data yang tidak valid.
 */
class TC13_12Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_12(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index', ['simulate_db_error' => 1]))
                ->pause(2000)
                ->assertSee('Kegagalan pemuatan data')
                ->assertSee('Data laporan tidak ditemukan')
                ->assertDontSee('INFRA-001')
                ->assertDontSee('INFRA-002')
                ->pause(2000);
        });
    }
}

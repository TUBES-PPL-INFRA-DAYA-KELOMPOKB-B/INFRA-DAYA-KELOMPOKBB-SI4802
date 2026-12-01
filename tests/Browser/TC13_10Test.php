<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-10 (Normal)
 * Skenario : ADM1 login, Buka halaman tanpa menggunakan filter atau kata kunci.
 * Masukan  : Semua filter kosong
 * Ekspektasi: Sistem menampilkan seluruh laporan yang tersedia.
 */
class TC13_10Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_10(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->assertSee('Daftar Aduan Kerusakan Infrastruktur')
                ->assertSee('INFRA-001')
                ->assertSee('INFRA-002')
                ->assertInputValue('search', '')
                ->assertSelected('status', '')
                ->assertSelected('kategori_id', '')
                ->assertSelected('kecamatan_id', '')
                ->pause(2000);
        });
    }
}

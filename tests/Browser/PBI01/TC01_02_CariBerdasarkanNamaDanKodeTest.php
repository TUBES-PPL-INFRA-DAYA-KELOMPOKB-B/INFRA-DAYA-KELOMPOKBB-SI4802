<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-02 [Normal]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Cari berdasarkan nama dan kode secara terpisah
 * Input: "Coblong"; "32.73.15"
 * Expected Output: Hanya baris kecamatan yang cocok ditampilkan
 */
class TC01_02_CariBerdasarkanNamaDanKodeTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_02_cari_kecamatan_berdasarkan_nama_dan_kode_secara_terpisah(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $sukasari = Kecamatan::where('nama_kecamatan', 'Sukasari')->firstOrFail();

        $this->browse(function (Browser $browser) use ($adm1, $coblong, $sukasari) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1000)
                ->typeSlowly('search', $coblong->nama_kecamatan, 150)
                ->pause(800)
                ->press('Cari')
                ->waitForText($coblong->nama_kecamatan)
                ->pause(1500)
                ->assertSee($coblong->nama_kecamatan)
                ->assertSee($coblong->kode_kecamatan)
                ->assertDontSee($sukasari->nama_kecamatan)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1000)
                ->typeSlowly('search', $sukasari->kode_kecamatan, 150)
                ->pause(800)
                ->press('Cari')
                ->waitForText($sukasari->nama_kecamatan)
                ->pause(1500)
                ->assertSee($sukasari->nama_kecamatan)
                ->assertSee($sukasari->kode_kecamatan)
                ->assertDontSee($coblong->nama_kecamatan)
                ->pause(2000);
        });
    }
}

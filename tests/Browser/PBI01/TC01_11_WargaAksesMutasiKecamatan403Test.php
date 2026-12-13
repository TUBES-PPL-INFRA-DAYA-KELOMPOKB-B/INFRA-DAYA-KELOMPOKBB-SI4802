<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-11 [Exception]
 * Prasyarat: W1 telah login (Warga)
 * Langkah Pengujian: Akses URL daftar kecamatan sebagai warga
 * Input: Akses langsung /admin/kecamatan
 * Expected Output: Akses ditolak (403 Forbidden); data target tetap
 */
class TC01_11_WargaAksesMutasiKecamatan403Test extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_11_warga_akses_daftar_dan_mutasi_ditolak_403(): void
    {
        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kec = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();

        $this->browse(function (Browser $browser) use ($w1) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1800)
                ->assertSee('403');
        });

        $this->assertDatabaseHas('kecamatan', [
            'id' => $kec->id,
            'nama_kecamatan' => 'Coblong',
        ]);
    }
}

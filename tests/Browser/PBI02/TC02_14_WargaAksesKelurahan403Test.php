<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-14 [Exception]
 * Prasyarat: W1 telah login (Warga)
 * Langkah Pengujian: Akses langsung ke URL /admin/kelurahan
 * Input: Request via sesi W1
 * Expected Output: Akses ditolak (403 Forbidden); data target tetap aman
 */
class TC02_14_WargaAksesKelurahan403Test extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_14_warga_akses_kelurahan_ditolak_403(): void
    {
        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $kel1 = Kelurahan::where('nama_kelurahan', 'Dago')->firstOrFail();

        $this->browse(function (Browser $browser) use ($w1) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1800)
                ->assertSee('403');
        });

        $this->assertDatabaseHas('kelurahan', [
            'id' => $kel1->id,
            'nama_kelurahan' => 'Dago',
        ]);
    }
}

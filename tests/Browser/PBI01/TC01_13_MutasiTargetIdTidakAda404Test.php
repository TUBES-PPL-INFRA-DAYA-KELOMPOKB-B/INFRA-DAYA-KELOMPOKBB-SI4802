<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-13 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Kirim mutasi (Update/Delete) terhadap KEC_X (ID tidak ada)
 * Input: Target ID tidak ada
 * Expected Output: Ditolak (404 Not Found); record lain tetap utuh
 */
class TC01_13_MutasiTargetIdTidakAda404Test extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_13_mutasi_id_tidak_ada_menghasilkan_404(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec = Kecamatan::where('nama_kecamatan', 'Coblong')->first()
            ?? Kecamatan::factory()->create(['kode_kecamatan' => '32.73.08', 'nama_kecamatan' => 'Coblong']);

        $targetIdTidakAda = 999999;

        $this->browse(function (Browser $browser) use ($adm1, $targetIdTidakAda) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->pause(1000)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1000);

            // 1. Kirim mutasi DELETE terhadap KEC_X (ID tidak ada)
            $browser->script("
                let f = document.createElement('form');
                f.method = 'POST';
                f.action = '/admin/kecamatan/{$targetIdTidakAda}';
                let m = document.createElement('input');
                m.type = 'hidden';
                m.name = '_method';
                m.value = 'DELETE';
                f.appendChild(m);
                let t = document.createElement('input');
                t.type = 'hidden';
                t.name = '_token';
                t.value = document.querySelector('meta[name=\"csrf-token\"]').content;
                f.appendChild(t);
                document.body.appendChild(f);
                f.submit();
            ");

            $browser->pause(1500)
                ->assertSee('404');

            // 2. Akses langsung terhadap KEC_X (ID tidak ada)
            $browser->visit(route('admin.kecamatan.edit', $targetIdTidakAda))
                ->pause(1500)
                ->assertSee('404');
        });

        $this->assertDatabaseHas('kecamatan', [
            'id' => $kec->id,
            'nama_kecamatan' => 'Coblong',
        ]);
    }
}

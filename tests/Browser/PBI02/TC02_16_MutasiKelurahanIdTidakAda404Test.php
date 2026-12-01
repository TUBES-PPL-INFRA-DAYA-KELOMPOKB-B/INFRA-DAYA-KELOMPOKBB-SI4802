<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-16 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Kirim mutasi (Update/Delete) terhadap KEL_X (ID tidak ada)
 * Input: Target ID tidak ada (888 / KEL_X)
 * Expected Output: Ditolak (404 Not Found); record lain tetap utuh
 */
class TC02_16_MutasiKelurahanIdTidakAda404Test extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_16_kelurahan_id_tidak_ada_404(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::where('nama_kecamatan', 'Coblong')->first()
            ?? Kecamatan::factory()->create(['kode_kecamatan' => '32.73.08', 'nama_kecamatan' => 'Coblong']);
        $kel1 = Kelurahan::where('nama_kelurahan', 'Dago')->first()
            ?? Kelurahan::factory()->create(['kecamatan_id' => $kec1->id, 'kode_kelurahan' => '3273081001', 'nama_kelurahan' => 'Dago']);

        $targetIdTidakAda = 888;

        $this->browse(function (Browser $browser) use ($adm1, $targetIdTidakAda) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->pause(1000)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1000);

            // 1. Kirim mutasi DELETE terhadap KEL_X (ID tidak ada)
            $browser->script("
                let f = document.createElement('form');
                f.method = 'POST';
                f.action = '/admin/kelurahan/{$targetIdTidakAda}';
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

            // 2. Akses langsung terhadap KEL_X (ID tidak ada)
            $browser->visit(route('admin.kelurahan.edit', $targetIdTidakAda))
                ->pause(1500)
                ->assertSee('404');
        });

        $this->assertDatabaseHas('kelurahan', [
            'id' => $kel1->id,
            'nama_kelurahan' => 'Dago',
        ]);
    }
}

<?php

namespace Tests\Browser\PBI01;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-09 [Exception]
 * Prasyarat: ADM1 login; KEC1 terikat data kelurahan
 * Langkah Pengujian: Pilih Hapus pada KEC1 -> konfirmasi
 * Input: KEC1 (memiliki kelurahan)
 * Expected Output: Ditolak; muncul pesan kecamatan tidak dapat dihapus karena memiliki kelurahan; data tetap
 */
class TC01_09_HapusKecamatanTerikatKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_09_hapus_kecamatan_yang_terikat_kelurahan_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $firstKec = Kecamatan::has('kelurahans')->orderBy('nama_kecamatan')->first();

        $this->browse(function (Browser $browser) use ($adm1, $firstKec) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index', ['edit_id' => $firstKec->id]))
                ->pause(1200)
                ->press('Hapus')
                ->waitForText('Kecamatan tidak dapat dihapus karena masih memiliki data kelurahan.')
                ->assertSee('Kecamatan tidak dapat dihapus karena masih memiliki data kelurahan.')
                ->assertSee($firstKec->nama_kecamatan)
                ->pause(1800);
        });

        $this->assertDatabaseHas('kecamatan', [
            'id' => $firstKec->id,
            'kode_kecamatan' => $firstKec->kode_kecamatan,
            'nama_kecamatan' => $firstKec->nama_kecamatan,
        ]);
    }
}

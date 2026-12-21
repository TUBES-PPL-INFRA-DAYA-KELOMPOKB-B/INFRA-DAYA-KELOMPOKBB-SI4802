<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-08
 * Jenis       : Exception
 * Skenario    : Sistem menjaga keterkaitan kategori dengan laporan kerusakan ketika kategori akan dihapus.
 * Test Case   : TC-KK-11
 */
class TC_KK_11_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menolak penghapusan kategori yang memiliki laporan (PBI-10)
    public function test_sistem_menolak_penghapusan_kategori_yang_memiliki_laporan(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk11.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-011',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-011-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Saluran Drainase Utama',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-KK-11',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Drainase Meluap Saat Hujan',
            'deskripsi_kondisi' => 'Gorong-gorong tersumbat sampah',
            'latitude' => -6.8900,
            'longitude' => 107.6100,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'tinggi',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.index'))
                ->pause(2000)
                ->assertSee('Saluran Drainase Utama')
                ->script("confirmDelete('/admin/kategori/{$kategori->id}', '{$kategori->nama_kategori}');");

            $browser->waitFor('#deleteModal:not(.hidden)')
                ->pause(2000)
                ->press('Ya, Hapus')
                ->waitForLocation('/admin/kategori')
                ->pause(2000)
                ->assertSee('tidak dapat dihapus karena masih digunakan')
                ->assertSee('Saluran Drainase Utama');
        });

        $this->assertDatabaseHas('kategori_infrastruktur', [
            'id' => $kategori->id,
        ]);
    }
}


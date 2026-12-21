<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-08
 * Jenis       : Normal
 * Skenario    : Sistem menampilkan kembali nilai tingkat keparahan pada laporan yang telah tersimpan.
 * Test Case   : TC-TK-09
 */
class TC_TK_09_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menampilkan kembali tingkat keparahan pada laporan tersimpan (PBI-11)
    public function test_sistem_menampilkan_kembali_tingkat_keparahan_pada_laporan_tersimpan(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk09.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-099',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-099-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jembatan Ambles',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-TK-09',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jembatan Ambles di Sekitar Sungai',
            'deskripsi_kondisi' => 'Kondisi pondasi jembatan retak dan ambles',
            'latitude' => -6.8900,
            'longitude' => 107.6100,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'kritis',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $laporan) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $laporan->id))
                ->pause(2500)
                ->assertSee('Jembatan Ambles di Sekitar Sungai')
                ->assertSee('Kritis')
                ->pause(2500);
        });
    }
}


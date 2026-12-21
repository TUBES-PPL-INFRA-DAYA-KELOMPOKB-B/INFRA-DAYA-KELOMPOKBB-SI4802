<?php

namespace Tests\Browser\PBI_12;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS03-02
 * Jenis       : Normal
 * Skenario    : Warga menyaring laporan berdasarkan masing-masing kategori infrastruktur.
 * Test Case   : TC03-04
 */
class TC03_04_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga menyaring peta kategori pju (PBI-12)
    public function test_warga_menyaring_peta_kategori_pju(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-034', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => 'BDG-034-01', 'nama_kelurahan' => 'Dago']);

        $katPju = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Penerangan Jalan Umum',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-PJU-01',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $katPju->id,
            'judul' => 'Lampu PJU Padam Sepanjang Jalan',
            'deskripsi_kondisi' => 'Kondisi gelap gulita di malam hari',
            'latitude' => -6.8903,
            'longitude' => 107.6103,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
        ]);

        $this->browse(function (Browser $browser) use ($katPju) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->select('@filter-kategori', (string) $katPju->id)
                ->pause(2500)
                ->assertSelected('@filter-kategori', (string) $katPju->id)
                ->pause(2500);
        });
    }
}


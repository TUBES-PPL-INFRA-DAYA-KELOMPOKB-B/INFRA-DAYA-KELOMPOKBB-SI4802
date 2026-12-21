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
 * Test Case   : TC03-02
 */
class TC03_02_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga menyaring peta kategori jalan raya (PBI-12)
    public function test_warga_menyaring_peta_kategori_jalan_raya(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-032', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => 'BDG-032-01', 'nama_kelurahan' => 'Dago']);

        $katJalan = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Raya',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $katDrainase = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Drainase',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-JALAN-01',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $katJalan->id,
            'judul' => 'Aspal Ambles di Jalan Dago',
            'deskripsi_kondisi' => 'Kondisi berlubang parah',
            'latitude' => -6.8901,
            'longitude' => 107.6101,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        $this->browse(function (Browser $browser) use ($katJalan) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->select('@filter-kategori', (string) $katJalan->id)
                ->pause(2500)
                ->assertSelected('@filter-kategori', (string) $katJalan->id)
                ->pause(2500);
        });
    }
}


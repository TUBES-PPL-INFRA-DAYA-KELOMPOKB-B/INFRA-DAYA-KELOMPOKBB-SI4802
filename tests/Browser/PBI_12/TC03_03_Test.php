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
 * Test Case   : TC03-03
 */
class TC03_03_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga menyaring peta kategori saluran drainase (PBI-12)
    public function test_warga_menyaring_peta_kategori_saluran_drainase(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-033', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => 'BDG-033-01', 'nama_kelurahan' => 'Dago']);

        $katDrainase = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Saluran Drainase',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-DRAIN-01',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $katDrainase->id,
            'judul' => 'Drainase Mampet Meluap',
            'deskripsi_kondisi' => 'Sampah menumpuk di gorong-gorong',
            'latitude' => -6.8902,
            'longitude' => 107.6102,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
        ]);

        $this->browse(function (Browser $browser) use ($katDrainase) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->select('@filter-kategori', (string) $katDrainase->id)
                ->pause(2500)
                ->assertSelected('@filter-kategori', (string) $katDrainase->id)
                ->pause(2500);
        });
    }
}


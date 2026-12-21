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
 * Test Case   : TC03-05
 */
class TC03_05_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga menyaring peta kategori jembatan tanggul (PBI-12)
    public function test_warga_menyaring_peta_kategori_jembatan_tanggul(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-035', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => 'BDG-035-01', 'nama_kelurahan' => 'Dago']);

        $katJembatan = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jembatan dan Tanggul Air',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-JEMB-01',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $katJembatan->id,
            'judul' => 'Tanggul Air Retak Sepanjang 10 Meter',
            'deskripsi_kondisi' => 'Rentan jebol jika debit air naik drastis',
            'latitude' => -6.8904,
            'longitude' => 107.6104,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'kritis',
        ]);

        $this->browse(function (Browser $browser) use ($katJembatan) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->select('@filter-kategori', (string) $katJembatan->id)
                ->pause(2500)
                ->assertSelected('@filter-kategori', (string) $katJembatan->id)
                ->pause(2500);
        });
    }
}


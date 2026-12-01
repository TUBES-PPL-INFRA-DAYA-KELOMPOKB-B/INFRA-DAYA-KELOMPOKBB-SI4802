<?php

namespace Tests\Feature\PBI08;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC08-06 [Exception]
 * Prasyarat: W1 memanipulasi request
 * Langkah Pengujian: Kirim payload POST langsung dengan titik koordinat di luar wilayah
 * Input Data: latitude & longitude = LOC_LUAR (-6.20000000, 106.81666600 [Jakarta])
 * Expected Output: Sistem menolak penyimpanan karena koordinat berada di luar batas wilayah Kota Bandung
 */
class TC08_06_KoordinatLuarWilayahBandungDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_06_koordinat_luar_wilayah_bandung_ditolak(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);
        $file = UploadedFile::fake()->image('bukti.jpg')->size(1024);

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan Rusak di Luar Kota Bandung',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Mencoba kirim titik Jakarta.',
            'latitude' => -6.20000000,
            'longitude' => 106.81666600,
            'foto_bukti_sebelum' => $file,
        ]);

        $response->assertSessionHasErrors(['latitude', 'longitude']);
        $this->assertEquals(
            'Koordinat berada di luar rentang administratif Kota Bandung.',
            session('errors')->first('latitude')
        );
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


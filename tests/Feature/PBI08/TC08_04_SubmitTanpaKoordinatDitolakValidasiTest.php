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
 * TC08-04 [Exception]
 * Prasyarat: W1 mengisi form
 * Langkah Pengujian: Isi semua field teks dan foto, namun kosongkan / jangan geser penanda peta, lalu submit
 * Input Data: latitude = NULL, longitude = NULL
 * Expected Output: Sistem menolak submit; muncul pesan galat "Titik koordinat pada peta wajib ditentukan"
 */
class TC08_04_SubmitTanpaKoordinatDitolakValidasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_04_submit_tanpa_koordinat_ditolak_validasi(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);
        $file = UploadedFile::fake()->image('bukti.jpg')->size(1024);

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan Rusak Tanpa Koordinat',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Kondisi aspal berlubang di tengah jalan.',
            'latitude' => null,
            'longitude' => null,
            'foto_bukti_sebelum' => $file,
        ]);

        $response->assertSessionHasErrors(['latitude', 'longitude']);
        $this->assertEquals(
            'Titik koordinat pada peta wajib ditentukan.',
            session('errors')->first('latitude')
        );
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


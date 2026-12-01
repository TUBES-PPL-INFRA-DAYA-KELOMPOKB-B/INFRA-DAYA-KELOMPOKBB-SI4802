<?php

namespace Tests\Feature\PBI07;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC07-02 [Exception]
 * Prasyarat: W1 login
 * Langkah Pengujian: Kosongkan field Judul dan Deskripsi, pilih kategori & wilayah, submit
 * Input: Judul: "", Deskripsi: "", Kategori: KAT1, IMG_VALID
 * Expected Output: Validasi gagal; pesan error muncul; data tidak bertambah
 */
class TC07_02_ValidasiJudulDeskripsiKosongTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_02_judul_dan_deskripsi_kosong_ditolak_validasi(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);
        $file = UploadedFile::fake()->image('bukti.jpg')->size(1024);

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => '',
            'deskripsi_kondisi' => '',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $file,
        ]);

        $response->assertSessionHasErrors(['judul', 'deskripsi_kondisi']);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


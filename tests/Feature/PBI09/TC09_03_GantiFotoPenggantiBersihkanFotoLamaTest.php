<?php

namespace Tests\Feature\PBI09;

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
 * TC09-03 [Normal]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Buka form edit, unggah IMG_NEW sebagai pengganti foto lama, klik simpan
 * Input Data: Berkas: IMG_NEW
 * Expected Output: Foto baru tersimpan di storage; path di DB terbarui; foto lama dibersihkan dari server
 */
class TC09_03_GantiFotoPenggantiBersihkanFotoLamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_03_foto_baru_tersimpan_dan_foto_lama_dibersihkan(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $oldFilePath = 'laporan/sebelum/foto_lama.jpg';
        Storage::disk('public')->put($oldFilePath, 'isi_foto_lama');

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0003',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jalan Rusak Dago',
            'deskripsi_kondisi' => 'Kondisi aspal berlubang.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => $oldFilePath,
            'status' => 'menunggu_verifikasi',
        ]);

        $newFile = UploadedFile::fake()->image('foto_baru.jpg')->size(1024);

        $response = $this->actingAs($warga)->put(route('warga.laporan.update', $laporan->id), [
            'judul' => $laporan->judul,
            'deskripsi_kondisi' => $laporan->deskripsi_kondisi,
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => $newFile,
        ]);

        $response->assertRedirect(route('warga.laporan.show', $laporan->id));

        $laporan->refresh();

        // 1. Path di DB terbarui
        $this->assertNotEquals($oldFilePath, $laporan->foto_bukti_sebelum);

        // 2. Foto baru tersimpan di storage
        Storage::disk('public')->assertExists($laporan->foto_bukti_sebelum);

        // 3. Foto lama dibersihkan dari server
        Storage::disk('public')->assertMissing($oldFilePath);
    }
}


<?php

namespace Tests\Feature\PBI07;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC07-05 [Exception]
 * Prasyarat: W1 login
 * Langkah Pengujian: Unggah berkas gambar dengan ukuran melampaui batas (> 5 MB)
 * Input: Form valid, Foto: IMG_BIG (6.5 MB)
 * Expected Output: Validasi ditolak; pesan "Ukuran berkas gambar maksimal 5 MB" ditampilkan
 */
class TC07_05_UkuranFotoMelebihi5MbDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_05_unggahan_foto_melebihi_5mb_ditolak_validasi(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $oversizedFile = UploadedFile::fake()->image('foto_besar.png')->size(6500); // 6.5 MB (> 5120 KB)

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan Rusak Berat',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Kondisi aspal ambles.',
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $oversizedFile,
        ]);

        $response->assertSessionHasErrors(['foto_bukti_sebelum']);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


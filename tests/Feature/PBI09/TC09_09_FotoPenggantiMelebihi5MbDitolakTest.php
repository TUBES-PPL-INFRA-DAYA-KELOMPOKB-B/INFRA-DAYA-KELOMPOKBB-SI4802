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
 * TC09-09 [Exception]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Unggah foto pengganti baru dengan ukuran IMG_BIG (7 MB) saat edit
 * Input Data: Berkas: IMG_BIG
 * Expected Output: Validasi form menolak simpan; pesan "Ukuran foto maksimal 5 MB" muncul; data lama tidak berubah
 */
class TC09_09_FotoPenggantiMelebihi5MbDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_09_foto_pengganti_melebihi_5mb_ditolak(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0009',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Siap Edit Foto',
            'deskripsi_kondisi' => 'Kondisi aspal rusak.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/foto_asli.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $oversizedFile = UploadedFile::fake()->image('foto_7mb.jpg')->size(7000); // 7 MB

        $response = $this->actingAs($warga)->put(route('warga.laporan.update', $laporan->id), [
            'judul' => $laporan->judul,
            'deskripsi_kondisi' => $laporan->deskripsi_kondisi,
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => $oversizedFile,
        ]);

        $response->assertSessionHasErrors(['foto_bukti_sebelum']);
        $laporan->refresh();
        $this->assertEquals('laporan/sebelum/foto_asli.jpg', $laporan->foto_bukti_sebelum);
    }
}


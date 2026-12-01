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
 * TC07-04 [Exception]
 * Prasyarat: W1 login
 * Langkah Pengujian: Unggah berkas bukan format foto yang diizinkan (misal PDF)
 * Input: Form valid, Foto: IMG_INVALID (.pdf)
 * Expected Output: Validasi gagal; pesan error format berkas gambar ditampilkan
 */
class TC07_04_FormatBerkasBukanGambarDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_04_format_berkas_pdf_atau_dokumen_ditolak_validasi(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $invalidFile = UploadedFile::fake()->create('bukti_dokumen.pdf', 500, 'application/pdf');

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan Rusak Berat',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Kondisi aspal rusak parah.',
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $invalidFile,
        ]);

        $response->assertSessionHasErrors(['foto_bukti_sebelum']);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


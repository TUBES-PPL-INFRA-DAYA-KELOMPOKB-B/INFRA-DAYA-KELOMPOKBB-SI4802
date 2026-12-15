<?php

namespace Tests\Feature\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TC_ANON_04_MenolakFileInvalidLebihDari5MbAtauNonGambarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-04 (Exception):
     * GUEST1 mengisi kolom teks dengan lengkap lalu mengunggah FILE_INVALID (> 5 MB atau ekstensi .pdf/.exe).
     */
    public function test_tc_anon_04_menolak_file_invalid_lebih_dari_5mb_atau_non_gambar(): void
    {
        Storage::fake('public');

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'KEC-01',
            'nama_kecamatan' => 'Lengkong',
        ]);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-01',
            'nama_kelurahan' => 'Turangga',
        ]);
        KategoriInfrastruktur::create([
            'id' => 1,
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan dan trotoar',
            'bobot_prioritas' => 3,
        ]);

        $basePayload = [
            'kategori_id' => 1,
            'kelurahan_id' => $kelurahan->id,
            'judul' => 'Jalan berlubang parah',
            'deskripsi' => 'Jalan berlubang parah di depan sekolah.',
            'deskripsi_kondisi' => 'Jalan berlubang parah di depan sekolah.',
            'alamat_lokasi' => 'Jl. Buah Batu No. 45',
            'patokan_lokasi' => 'Jl. Buah Batu No. 45',
            'latitude' => -6.9451,
            'longitude' => 107.6382,
            'g-recaptcha-response' => 'CAPTCHA_VALID',
        ];

        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');
        $respPdf = $this->post(route('warga.laporan.store'), array_merge($basePayload, [
            'foto' => $pdfFile,
            'foto_bukti_sebelum' => $pdfFile,
        ]));
        $respPdf->assertSessionHasErrors('foto_bukti_sebelum');

        $oversizeFile = UploadedFile::fake()->image('besar.jpg', 1200, 1200)->size(6000);
        $respSize = $this->post(route('warga.laporan.store'), array_merge($basePayload, [
            'foto' => $oversizeFile,
            'foto_bukti_sebelum' => $oversizeFile,
        ]));
        $respSize->assertSessionHasErrors('foto_bukti_sebelum');

        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}

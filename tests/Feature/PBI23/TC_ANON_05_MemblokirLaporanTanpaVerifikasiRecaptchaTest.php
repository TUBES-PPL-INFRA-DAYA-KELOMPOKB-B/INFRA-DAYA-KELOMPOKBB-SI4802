<?php

namespace Tests\Feature\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TC_ANON_05_MemblokirLaporanTanpaVerifikasiRecaptchaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-05 (Exception):
     * GUEST1 mengisi form dengan lengkap tetapi mengirimkan formulir tanpa menyelesaikan verifikasi reCAPTCHA.
     */
    public function test_tc_anon_05_memblokir_laporan_tanpa_verifikasi_recaptcha(): void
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

        $fotoValid = UploadedFile::fake()->image('foto_valid.jpg', 800, 600)->size(1024);

        $response = $this->from(route('warga.laporan.create'))
            ->post(route('warga.laporan.store'), [
                'kategori_id' => 1,
                'kelurahan_id' => $kelurahan->id,
                'judul' => 'Jalan berlubang parah',
                'deskripsi' => 'Jalan berlubang parah di depan sekolah.',
                'deskripsi_kondisi' => 'Jalan berlubang parah di depan sekolah.',
                'alamat_lokasi' => 'Jl. Buah Batu No. 45',
                'patokan_lokasi' => 'Jl. Buah Batu No. 45',
                'latitude' => -6.9451,
                'longitude' => 107.6382,
                'foto' => $fotoValid,
                'foto_bukti_sebelum' => $fotoValid,
                'g-recaptcha-response' => '',
            ]);

        $response->assertRedirect(route('warga.laporan.create'));
        $response->assertSessionHasErrors('g-recaptcha-response');
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}

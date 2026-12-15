<?php

namespace Tests\Feature\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TC_ANON_07_RateLimiterMenolakRequestKe6Dalam1MenitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-07 (Exception):
     * GUEST1 mengirimkan 6 request POST laporan berturut-turut dari IP yang sama
     * dalam 1 menit; request ke-6 ditolak oleh Rate Limiter dengan HTTP 429 Too Many Requests.
     */
    public function test_tc_anon_07_rate_limiter_menolak_request_ke_6_dalam_1_menit(): void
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

        for ($i = 1; $i <= 5; $i++) {
            $foto = UploadedFile::fake()->image("foto_{$i}.jpg", 400, 400)->size(256);
            $response = $this->post(route('warga.laporan.store'), [
                'kategori_id' => 1,
                'kelurahan_id' => $kelurahan->id,
                'judul' => "Laporan Ke-{$i}",
                'deskripsi' => 'Jalan berlubang parah di depan sekolah.',
                'deskripsi_kondisi' => 'Jalan berlubang parah di depan sekolah.',
                'alamat_lokasi' => 'Jl. Buah Batu No. 45',
                'patokan_lokasi' => 'Jl. Buah Batu No. 45',
                'latitude' => -6.9451,
                'longitude' => 107.6382,
                'foto' => $foto,
                'foto_bukti_sebelum' => $foto,
                'g-recaptcha-response' => 'CAPTCHA_VALID',
            ]);
            $response->assertStatus(302);
        }

        $foto6 = UploadedFile::fake()->image('foto_6.jpg', 400, 400)->size(256);
        $sixthResponse = $this->post(route('warga.laporan.store'), [
            'kategori_id' => 1,
            'kelurahan_id' => $kelurahan->id,
            'judul' => 'Laporan Ke-6',
            'deskripsi' => 'Jalan berlubang parah di depan sekolah.',
            'deskripsi_kondisi' => 'Jalan berlubang parah di depan sekolah.',
            'alamat_lokasi' => 'Jl. Buah Batu No. 45',
            'patokan_lokasi' => 'Jl. Buah Batu No. 45',
            'latitude' => -6.9451,
            'longitude' => 107.6382,
            'foto' => $foto6,
            'foto_bukti_sebelum' => $foto6,
            'g-recaptcha-response' => 'CAPTCHA_VALID',
        ]);

        $sixthResponse->assertStatus(429);
    }
}

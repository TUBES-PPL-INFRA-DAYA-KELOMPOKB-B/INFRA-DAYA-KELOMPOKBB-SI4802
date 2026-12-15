<?php

namespace Tests\Feature\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TC_ANON_01_GuestMengirimLaporanValidTanpaLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-01 (Normal):
     * GUEST1 membuka halaman form pengaduan publik, mengisi seluruh kolom wajib,
     * mengunggah FOTO_VALID, mencentang CAPTCHA_VALID, lalu klik "Kirim Laporan".
     */
    public function test_tc_anon_01_guest_mengirim_laporan_valid_tanpa_login(): void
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

        $getResponse = $this->get(route('warga.laporan.create'));
        $getResponse->assertOk();

        $fotoValid = UploadedFile::fake()->image('foto_valid.jpg', 800, 600)->size(1024);

        $postResponse = $this->post(route('warga.laporan.store'), [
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
            'g-recaptcha-response' => 'CAPTCHA_VALID',
        ]);

        $this->assertDatabaseHas('laporan_kerusakan', [
            'judul' => 'Jalan berlubang parah',
            'user_id' => null,
            'is_anonim' => true,
            'status' => 'baru',
        ]);

        $laporan = LaporanKerusakan::where('judul', 'Jalan berlubang parah')->firstOrFail();
        $this->assertNotEmpty($laporan->kode_tiket);
        $this->assertNotEmpty($laporan->tracking_token);

        $postResponse->assertRedirect();
        $confirmResponse = $this->followingRedirects()->get($postResponse->headers->get('Location'));
        $confirmResponse->assertOk();
        $confirmResponse->assertSee($laporan->kode_tiket);
        $confirmResponse->assertSee($laporan->tracking_token);
    }
}

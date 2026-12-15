<?php

namespace Tests\Feature\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TC_ANON_02_GuestMengirimLaporanDenganKontakOpsionalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-02 (Normal):
     * GUEST1 mengisi form disertai kontak opsional (nama alias dan nomor WhatsApp),
     * tersimpan di database dan dapat dilihat oleh ADM1 pada halaman detail tiket.
     */
    public function test_tc_anon_02_guest_mengirim_laporan_dengan_kontak_opsional(): void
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

        $this->post(route('warga.laporan.store'), [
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
            'nama_pelapor_anonim' => 'Warga Buah Batu',
            'kontak_pelapor' => '081234567890',
            'g-recaptcha-response' => 'CAPTCHA_VALID',
        ]);

        $this->assertDatabaseHas('laporan_kerusakan', [
            'judul' => 'Jalan berlubang parah',
            'nama_pelapor_anonim' => 'Warga Buah Batu',
            'kontak_pelapor' => '081234567890',
        ]);

        $laporan = LaporanKerusakan::where('judul', 'Jalan berlubang parah')->firstOrFail();

        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $adminResponse = $this->actingAs($adm1)->get(route('admin.verifikasi.show', $laporan->id));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Warga Buah Batu');
        $adminResponse->assertSee('081234567890');
    }
}

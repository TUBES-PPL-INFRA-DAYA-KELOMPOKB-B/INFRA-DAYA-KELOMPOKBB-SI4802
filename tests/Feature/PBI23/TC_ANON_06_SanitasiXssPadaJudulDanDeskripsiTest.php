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

class TC_ANON_06_SanitasiXssPadaJudulDanDeskripsiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-06 (Exception):
     * GUEST1 mengisi kolom judul dan deskripsi dengan tag `<script>alert('xss')</script>`
     * lalu mengirim laporan; tag `<script>` dibersihkan/di-escape.
     */
    public function test_tc_anon_06_sanitasi_xss_pada_judul_dan_deskripsi(): void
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
            'judul' => "<script>alert('xss')</script>Trotoar amblas",
            'deskripsi' => "<script>alert('xss')</script>Trotoar amblas",
            'deskripsi_kondisi' => "<script>alert('xss')</script>Trotoar amblas",
            'alamat_lokasi' => 'Jl. Buah Batu No. 45',
            'patokan_lokasi' => 'Jl. Buah Batu No. 45',
            'latitude' => -6.9451,
            'longitude' => 107.6382,
            'foto' => $fotoValid,
            'foto_bukti_sebelum' => $fotoValid,
            'g-recaptcha-response' => 'CAPTCHA_VALID',
        ]);

        $laporan = LaporanKerusakan::firstOrFail();

        $this->assertStringNotContainsString('<script>', $laporan->judul);
        $this->assertStringNotContainsString('<script>', $laporan->deskripsi_kondisi);

        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $adminResponse = $this->actingAs($adm1)->get(route('admin.verifikasi.show', $laporan->id));
        $adminResponse->assertOk();
        $adminResponse->assertDontSee("<script>alert('xss')</script>", false);
    }
}

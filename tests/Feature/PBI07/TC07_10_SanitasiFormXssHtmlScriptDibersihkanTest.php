<?php

namespace Tests\Feature\PBI07;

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
 * TC07-10 [Security]
 * Prasyarat: W1 login
 * Langkah Pengujian: Mengirimkan form berisi kode HTML/XSS berbahaya pada kolom judul dan deskripsi
 * Input: Judul: "<script>alert('xss')</script>Jalan Ambles"
 * Expected Output: Input disanitasi sehingga tidak mengeksekusi script berbahaya saat disimpan atau dirender
 */
class TC07_10_SanitasiFormXssHtmlScriptDibersihkanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_10_sanitasi_form_membersihkan_karakter_html_dan_script_xss(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);
        $file = UploadedFile::fake()->image('bukti.jpg')->size(1024);

        $payload = [
            'judul' => "<script>alert('xss')</script>Jalan Ambles di Dago",
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => "<b>Terdapat lubang</b> <img src=x onerror=alert(1)> yang dalam.",
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $file,
        ];

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), $payload);

        $laporan = LaporanKerusakan::latest()->first();
        $this->assertNotNull($laporan);

        // Nilai yang tersimpan tidak boleh mengandung tag script mentah
        $this->assertStringNotContainsString("<script>", $laporan->judul);
        $this->assertStringNotContainsString("onerror=alert", $laporan->deskripsi_kondisi);
    }
}


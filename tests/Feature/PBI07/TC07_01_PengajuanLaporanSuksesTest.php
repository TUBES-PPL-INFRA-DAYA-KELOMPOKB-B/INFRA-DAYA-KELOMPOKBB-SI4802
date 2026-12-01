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
 * TC07-01 [Normal]
 * Prasyarat: W1 login; Master data aktif
 * Langkah Pengujian: Buka form /warga/lapor, isi semua field valid, lampirkan IMG_VALID, submit
 * Input: Judul: "Jalan Berlubang Dekat Simpang Dago", KAT1, KEC1, KEL1, Deskripsi valid, IMG_VALID
 * Expected Output: Data tersimpan ke laporan_kerusakan; status Menunggu Verifikasi; nomor tiket terbit; file foto tersimpan di storage
 */
class TC07_01_PengajuanLaporanSuksesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_01_pengajuan_laporan_sukses_dan_status_menunggu_verifikasi(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => '32.73.06',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '32.73.06.1001',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan aspal jalan dan trotoar pejalan kaki',
            'bobot_prioritas' => 3,
        ]);

        $file = UploadedFile::fake()->image('lubang_dago.jpg', 600, 400)->size(2048); // 2 MB (IMG_VALID)

        $payload = [
            'judul' => 'Jalan Berlubang Dekat Simpang Dago',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Terdapat lubang berdiameter 60 cm yang membahayakan pengendara motor di jalur utama.',
            'patokan_lokasi' => 'Depan gerbang minimarket Dago',
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $file,
        ];

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), $payload);

        $laporan = LaporanKerusakan::latest()->first();

        $this->assertNotNull($laporan);
        $response->assertRedirect(route('warga.laporan.show', $laporan->id));
        $response->assertSessionHas('success');

        // Pastikan tiket berformat INFRA-YYYYMMDD-XXXX
        $this->assertMatchesRegularExpression('/^INFRA-\d{8}-\d{4}$/', $laporan->nomor_tiket);

        // Verifikasi ERD dan status default "menunggu_verifikasi"
        $this->assertEquals('menunggu_verifikasi', $laporan->status);
        $this->assertEquals($warga->id, $laporan->warga_id);
        $this->assertEquals($kategori->id, $laporan->kategori_id);
        $this->assertEquals($kelurahan->id, $laporan->kelurahan_id);
        $this->assertEquals('Jalan Berlubang Dekat Simpang Dago', $laporan->judul);

        // Verifikasi berkas foto tersimpan di storage disk public
        Storage::disk('public')->assertExists($laporan->foto_bukti_sebelum);

        // Verifikasi audit log di riwayat_status
        $this->assertDatabaseHas('riwayat_status', [
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'status' => 'menunggu_verifikasi',
        ]);
    }
}


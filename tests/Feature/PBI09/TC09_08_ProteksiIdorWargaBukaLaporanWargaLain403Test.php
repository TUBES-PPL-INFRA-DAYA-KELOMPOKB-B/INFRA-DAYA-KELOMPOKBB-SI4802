<?php

namespace Tests\Feature\PBI09;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC09-08 [Exception]
 * Prasyarat: W2 login (bukan pemilik laporan)
 * Langkah Pengujian: Akses URL /warga/laporan/501/edit (LAP_PENDING milik W1)
 * Input Data: URL ID laporan oleh W2
 * Expected Output: Akses ditolak (403 Forbidden); halaman edit tidak ditampilkan
 */
class TC09_08_ProteksiIdorWargaBukaLaporanWargaLain403Test extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_08_proteksi_idor_warga_lain_dilarang_akses_edit(): void
    {
        $warga1 = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $warga2 = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporanW1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0008',
            'warga_id' => $warga1->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Milik Warga 1',
            'deskripsi_kondisi' => 'Kondisi aspal rusak.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        // W2 mencoba mengakses halaman edit milik W1
        $response = $this->actingAs($warga2)->get(route('warga.laporan.edit', $laporanW1->id));

        $response->assertForbidden();
    }
}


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
 * TC09-07 [Exception]
 * Prasyarat: W1 login; LAP_DONE tersedia (selesai / diproses)
 * Langkah Pengujian: Kirim request HTTP PUT atau DELETE langsung ke endpoint LAP_DONE
 * Input Data: Request edit/batal via URL / API
 * Expected Output: Permintaan ditolak sistem (403 Forbidden / 422 Unprocessable); data laporan tetap
 */
class TC09_07_RequestPutDeleteLaporanSelesaiDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_07_request_put_dan_delete_laporan_selesai_ditolak(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporanDone = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0007',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Sudah Selesai',
            'deskripsi_kondisi' => 'Kondisi sudah tuntas diperbaiki dinas.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
        ]);

        // 1. Uji Request PUT edit langsung
        $putResponse = $this->actingAs($warga)->put(route('warga.laporan.update', $laporanDone->id), [
            'judul' => 'Judul Palsu Tidak Boleh Masuk',
            'deskripsi_kondisi' => 'Deskripsi palsu.',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
        ]);
        $putResponse->assertForbidden();

        // 2. Uji Request DELETE batal langsung
        $deleteResponse = $this->actingAs($warga)->delete(route('warga.laporan.destroy', $laporanDone->id), [
            'alasan_pembatalan' => 'Mencoba batalkan laporan yang sudah selesai.',
        ]);
        $deleteResponse->assertForbidden();

        // 3. Verifikasi data tetap dan tidak termutasi
        $laporanDone->refresh();
        $this->assertEquals('selesai', $laporanDone->status);
        $this->assertEquals('Laporan Sudah Selesai', $laporanDone->judul);
    }
}


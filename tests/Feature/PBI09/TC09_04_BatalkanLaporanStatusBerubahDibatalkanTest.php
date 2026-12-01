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
 * TC09-04 [Normal]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Klik tombol "Batalkan Laporan", konfirmasi pada dialog modal
 * Input Data: Klik konfirmasi: "Ya, Batalkan"
 * Expected Output: Status laporan berubah menjadi Dibatalkan; laporan ditarik dari antrean verifikasi dinas
 */
class TC09_04_BatalkanLaporanStatusBerubahDibatalkanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_04_warga_batalkan_laporan_pending_berubah_status(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0004',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Siap Dibatalkan',
            'deskripsi_kondisi' => 'Kondisi aspal rusak.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($warga)->delete(route('warga.laporan.destroy', $laporan->id), [
            'alasan_pembatalan' => 'Sudah diperbaiki swadaya oleh warga sekitar.',
        ]);

        $response->assertRedirect(route('warga.laporan.saya'));
        $response->assertSessionHas('success');

        $laporan->refresh();
        $this->assertEquals('dibatalkan', $laporan->status);

        // Verifikasi tercatat di riwayat status
        $this->assertDatabaseHas('riwayat_status', [
            'laporan_id' => $laporan->id,
            'status' => 'dibatalkan',
        ]);
    }
}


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
 * TC09-05 [Normal]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Klik tombol "Batalkan Laporan", lalu klik tombol "Batal / Tutup" pada dialog modal
 * Input Data: Klik: "Batal"
 * Expected Output: Dialog modal tertutup; status laporan tetap Menunggu Verifikasi; tidak ada mutasi data
 */
class TC09_05_TutupModalBatalStatusTetapPendingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_05_tutup_modal_batal_status_tetap_menunggu_verifikasi(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0005',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Batal Ditutup Modal',
            'deskripsi_kondisi' => 'Kondisi aspal rusak.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));

        $response->assertOk();
        $response->assertSee('Batalkan Pengajuan Laporan?');
        $response->assertSee('closeCancelModal()', false);

        // Pastikan tidak ada mutasi data dan status tetap
        $laporan->refresh();
        $this->assertEquals('menunggu_verifikasi', $laporan->status);
    }
}

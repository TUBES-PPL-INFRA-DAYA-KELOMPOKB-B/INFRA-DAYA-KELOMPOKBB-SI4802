<?php

namespace Tests\Feature\PBI09;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * TC09-01 [Normal]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Buka rincian LAP_PENDING, klik "Ubah Laporan", perbarui deskripsi teks, klik simpan
 * Input Data: Deskripsi: "Lubang semakin melebar setelah hujan semalam"
 * Expected Output: Data di tabel laporan_kerusakan terbarui; updated_at bertambah; pesan berhasil ditampilkan
 */
class TC09_01_PerbaruiDeskripsiLaporanPendingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_01_warga_perbarui_deskripsi_laporan_pending(): void
    {
        Carbon::setTestNow(now()->subDay());

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0001',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jalan Berlubang di Simpang Dago',
            'deskripsi_kondisi' => 'Kondisi awal sebelum pembaruan.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $oldUpdatedAt = $laporan->updated_at;

        Carbon::setTestNow(now()->addDay());

        $deskripsiBaru = 'Lubang semakin melebar setelah hujan semalam';

        $response = $this->actingAs($warga)->put(route('warga.laporan.update', $laporan->id), [
            'judul' => $laporan->judul,
            'deskripsi_kondisi' => $deskripsiBaru,
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
        ]);

        $response->assertRedirect(route('warga.laporan.show', $laporan->id));
        $response->assertSessionHas('success');

        $laporan->refresh();
        $this->assertEquals($deskripsiBaru, $laporan->deskripsi_kondisi);
        $this->assertTrue($laporan->updated_at->gt($oldUpdatedAt));
    }
}


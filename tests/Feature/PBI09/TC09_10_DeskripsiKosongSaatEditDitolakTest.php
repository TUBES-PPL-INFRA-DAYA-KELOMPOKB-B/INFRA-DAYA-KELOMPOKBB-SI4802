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
 * TC09-10 [Exception]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Hapus isi deskripsi hingga kosong saat edit lalu submit
 * Input Data: Deskripsi: ""
 * Expected Output: Validasi gagal; pesan error wajib diisi muncul; field mempertahankan data sebelumnya
 */
class TC09_10_DeskripsiKosongSaatEditDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_10_deskripsi_kosong_saat_edit_ditolak(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $deskripsiAwal = 'Deskripsi kondisi awal yang valid.';

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0010',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jalan Rusak Dago',
            'deskripsi_kondisi' => $deskripsiAwal,
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($warga)->put(route('warga.laporan.update', $laporan->id), [
            'judul' => $laporan->judul,
            'deskripsi_kondisi' => '',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
        ]);

        $response->assertSessionHasErrors(['deskripsi_kondisi']);

        $laporan->refresh();
        $this->assertEquals($deskripsiAwal, $laporan->deskripsi_kondisi);
    }
}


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
 * TC09-06 [Exception]
 * Prasyarat: W1 login; LAP_PROG tersedia (status: Diproses)
 * Langkah Pengujian: Buka rincian LAP_PROG (status: Diproses)
 * Input Data: Halaman rincian tiket
 * Expected Output: Tombol "Ubah Laporan" dan "Batalkan Laporan" tidak ditampilkan / berstatus disabled
 */
class TC09_06_LaporanDiprosesTombolAksiTerkunciDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_06_laporan_status_diproses_tombol_aksi_disabled(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0006',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Sudah Diproses',
            'deskripsi_kondisi' => 'Kondisi sedang diperbaiki tim dinas.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
        ]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));

        $response->assertOk();
        $response->assertSee('btn-edit-disabled', false);
        $response->assertSee('btn-cancel-disabled', false);
    }
}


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
 * TC09-02 [Normal]
 * Prasyarat: W1 login; LAP_PENDING tersedia
 * Langkah Pengujian: Buka form edit, geser penanda Leaflet.js ke posisi koordinat baru, klik simpan
 * Input Data: Koordinat baru: lat: -6.9012, lng: 107.6189
 * Expected Output: Nilai koordinat baru tersimpan akurat di basis data
 */
class TC09_02_UbahKoordinatLeafletPresisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc09_02_warga_ubah_koordinat_presisi_laporan(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261107-0002',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jalan Rusak Dago',
            'deskripsi_kondisi' => 'Kondisi aspal berlubang.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($warga)->put(route('warga.laporan.update', $laporan->id), [
            'judul' => $laporan->judul,
            'deskripsi_kondisi' => $laporan->deskripsi_kondisi,
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.90120000,
            'longitude' => 107.61890000,
        ]);

        $response->assertRedirect(route('warga.laporan.show', $laporan->id));

        $laporan->refresh();
        $this->assertEquals(-6.90120000, (float) $laporan->latitude);
        $this->assertEquals(107.61890000, (float) $laporan->longitude);
    }
}


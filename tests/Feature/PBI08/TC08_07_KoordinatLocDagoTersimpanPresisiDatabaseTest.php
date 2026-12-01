<?php

namespace Tests\Feature\PBI08;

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
 * TC08-07 [Normal]
 * Prasyarat: Form terisi valid & koordinat terisi
 * Langkah Pengujian: Tekan tombol Kirim Laporan
 * Input Data: Data valid dengan koordinat LOC_DAGO (-6.88540000, 107.61360000)
 * Expected Output: Nilai koordinat tersimpan presisi di tabel laporan_kerusakan pada kolom latitude dan longitude
 */
class TC08_07_KoordinatLocDagoTersimpanPresisiDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_07_koordinat_loc_dago_tersimpan_presisi_database(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);
        $file = UploadedFile::fake()->image('bukti.jpg')->size(1024);

        $payload = [
            'judul' => 'Jalan Berlubang di Simpang Dago',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Kondisi aspal rusak berlubang.',
            'latitude' => -6.88540000,
            'longitude' => 107.61360000,
            'foto_bukti_sebelum' => $file,
        ];

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), $payload);

        $response->assertSessionHasNoErrors();
        $laporan = LaporanKerusakan::latest()->first();

        $this->assertNotNull($laporan);
        $this->assertEquals(-6.88540000, (float) $laporan->latitude);
        $this->assertEquals(107.61360000, (float) $laporan->longitude);

        $this->assertDatabaseHas('laporan_kerusakan', [
            'id' => $laporan->id,
            'latitude' => -6.88540000,
            'longitude' => 107.61360000,
        ]);
    }
}


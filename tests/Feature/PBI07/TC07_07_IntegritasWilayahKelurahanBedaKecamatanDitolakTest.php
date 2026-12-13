<?php

namespace Tests\Feature\PBI07;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC07-07 [Exception]
 * Prasyarat: W1 login
 * Langkah Pengujian: Mengirim payload request POST langsung dengan ID kelurahan yang tidak valid/tidak ada di database
 * Input: Payload: kelurahan_id = 99999
 * Expected Output: Validasi server menolak integritas data wilayah; transaksi dibatalkan
 */
class TC07_07_IntegritasWilayahKelurahanBedaKecamatanDitolakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_07_kelurahan_id_tidak_valid_ditolak_validasi(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);
        $file = UploadedFile::fake()->image('bukti.jpg')->size(1024);

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan Rusak di Dago',
            'deskripsi_kondisi' => 'Kondisi aspal rusak parah.',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => 99999, // ID tidak ada di tabel kelurahan
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $file,
        ]);

        $response->assertSessionHasErrors(['kelurahan_id']);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


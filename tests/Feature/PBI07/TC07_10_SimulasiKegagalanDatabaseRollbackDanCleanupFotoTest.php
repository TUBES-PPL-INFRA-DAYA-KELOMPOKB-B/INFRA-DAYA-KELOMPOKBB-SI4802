<?php

namespace Tests\Feature\PBI07;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC07-10 [Exception]
 * Prasyarat: W1 login; Simulasi disk fail / database disconnect
 * Langkah Pengujian: Submit form lengkap dengan kegagalan pada saat penulisan database
 * Input Data: Form valid, IMG_VALID
 * Expected Output: Database transaction rollback; berkas foto yang sempat tersimpan dibersihkan otomatis; pesan kegagalan sistem ditampilkan
 */
class TC07_10_SimulasiKegagalanDatabaseRollbackDanCleanupFotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_10_simulasi_kegagalan_database_rollback_dan_cleanup_foto(): void
    {
        Storage::fake('public');

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $file = UploadedFile::fake()->image('bukti_kegagalan.jpg')->size(1024);

        // Pasang event dispatcher mocking untuk melempar exception saat model LaporanKerusakan disimpan
        LaporanKerusakan::saving(function () {
            throw new Exception('Simulasi kegagalan koneksi database (disconnect / disk fail)');
        });

        $payload = [
            'judul' => 'Jalan Berlubang Dekat Simpang Dago',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'deskripsi_kondisi' => 'Terdapat lubang berdiameter 60 cm di tengah jalan.',
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => $file,
        ];

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), $payload);

        // 1. Database transaction rollback: Tidak ada data tersimpan di database
        $this->assertDatabaseCount('laporan_kerusakan', 0);
        $this->assertDatabaseCount('riwayat_status', 0);

        // 2. Berkas foto yang sempat tersimpan dibersihkan otomatis dari storage
        $filesInStorage = Storage::disk('public')->allFiles('laporan/sebelum');
        $this->assertEmpty($filesInStorage, 'Berkas foto tidak dibersihkan saat terjadi kegagalan transaksi database.');

        // 3. Pesan kegagalan sistem ditampilkan ke pengguna
        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}


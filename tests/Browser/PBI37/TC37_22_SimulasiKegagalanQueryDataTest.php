<?php

namespace Tests\Browser\PBI37;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Laravel\Dusk\Browser;
use RuntimeException;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * TC37-22 [Exception]
 * Prasyarat: A1 login; sebelumnya ada hasil valid
 * Langkah Pengujian: Simulasikan kegagalan query saat menerapkan periode baru
 * Input: Fault pengambilan data
 * Expected Output: Keadaan gagal tampil; tidak ditampilkan sebagai hasil kosong atau rekap baru berhasil
 *
 * Catatan: Injeksi kegagalan RekapService dijalankan langsung pada HTTP kernel Laravel karena
 * php artisan serve berjalan di proses terpisah dari Dusk.
 */
class TC37_22_SimulasiKegagalanQueryDataTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    /**
     * Membuat akun uji terisolasi dan referensi wilayah/kategori yang tersedia.
     */
    private function createFixture(string $prefix): array
    {
        $suffix = uniqid();
        $admin = User::factory()->create([
            'name' => "Admin {$prefix} {$suffix}",
            'email' => "admin.{$prefix}.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => "Pimpinan {$prefix} {$suffix}",
            'email' => "pimpinan.{$prefix}.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'name' => "Warga {$prefix} {$suffix}",
            'email' => "warga.{$prefix}.{$suffix}@example.test",
            'role' => 'warga',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create([
            'name' => "Petugas {$prefix} {$suffix}",
            'email' => "petugas.{$prefix}.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P37',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::where('kecamatan_id', $kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-P37-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'bobot_prioritas' => 3,
        ]);

        return compact('admin', 'pimpinan', 'warga', 'petugas', 'kecamatan', 'kelurahan', 'kategori', 'suffix');
    }

    /**
     * Membuat laporan kerusakan dengan timestamp WIB yang dikonversi ke zona waktu penyimpanan aplikasi.
     */
    private function createLaporan(array $fx, array $overrides = []): LaporanKerusakan
    {
        $defaultTs = CarbonImmutable::create(2025, 1, 15, 10, 0, 0, 'Asia/Jakarta')
            ->setTimezone(config('app.timezone'));

        $createdAt = $overrides['created_at'] ?? $defaultTs;
        $updatedAt = $overrides['updated_at'] ?? $createdAt;
        unset($overrides['created_at'], $overrides['updated_at']);

        $data = array_merge([
            'nomor_tiket' => 'INFRA-P37-'.strtoupper(uniqid()),
            'warga_id' => $fx['warga']->id,
            'kelurahan_id' => $fx['kelurahan']->id,
            'kategori_id' => $fx['kategori']->id,
            'judul' => 'Laporan Uji PBI-37',
            'deskripsi_kondisi' => 'Deskripsi kondisi kerusakan infrastruktur untuk pengujian otomatis PBI-37.',
            'latitude' => -6.885000,
            'longitude' => 107.613000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ], $overrides);

        return LaporanKerusakan::create($data);
    }

    /**
     * Membersihkan record laporan & user uji agar database dusk tetap bersih antar-eksekusi.
     */
    private function cleanupFixture(array $fx, array $laporanIds = []): void
    {
        if ($laporanIds !== []) {
            LaporanKerusakan::whereIn('id', $laporanIds)->delete();
        }

        $userIds = array_filter([
            $fx['admin']->id ?? null,
            $fx['pimpinan']->id ?? null,
            $fx['warga']->id ?? null,
            $fx['petugas']->id ?? null,
        ]);

        if ($userIds !== []) {
            User::whereIn('id', $userIds)->delete();
        }
    }

    public function test_tc37_22_simulasi_kegagalan_query_data(): void
    {
        $fx = $this->createFixture('tc3722');

        try {
            // Pastikan tidak ada fault -> halaman normal bisa dimuat di browser
            $this->browse(function (Browser $browser) use ($fx) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2020-06-01&tanggal_akhir=2020-06-30')
                    ->waitFor('@rekap-meta-banner');
            });

            // Simulasikan kegagalan query pada RekapService sebelum HTTP kernel me-resolve controller
            $this->mock(RekapService::class, function ($mock) {
                $mock->shouldReceive('validatePeriodInput')->andReturn([
                    'valid' => true,
                    'tanggal_mulai' => '2020-06-01',
                    'tanggal_akhir' => '2020-06-30',
                    'errors' => [],
                ]);
                $mock->shouldReceive('getRekapData')->andThrow(new RuntimeException('Simulated DB fault'));
            });

            $failResp = $this->actingAs($fx['admin'])
                ->get('/admin/rekap?tanggal_mulai=2020-06-01&tanggal_akhir=2020-06-30');

            $failResp->assertStatus(500);
            $failResp->assertSee('Gagal Memuat Data Rekap');
            $failResp->assertSee('Coba Lagi');
            $failResp->assertDontSee('Tidak ada laporan pada periode ini');
        } finally {
            $this->cleanupFixture($fx);
        }
    }
}

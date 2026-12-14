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
 * TC37-23 [Normal]
 * Prasyarat: Fault pengambilan data telah dihapus
 * Langkah Pengujian: Pilih Coba Lagi
 * Input: Periode yang sebelumnya gagal (2020-05-01 s.d. 2020-05-31)
 * Expected Output: Hasil tampil sesuai periode yang diminta
 */
class TC37_23_PemulihanCobaLagiSetelahGagalTest extends DuskTestCase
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

    public function test_tc37_23_pemulihan_coba_lagi_setelah_gagal(): void
    {
        $fx = $this->createFixture('tc3723');
        $ts = CarbonImmutable::create(2020, 5, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $laporan = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3723-REC-'.$fx['suffix'],
            'created_at' => $ts,
        ]);

        try {
            // Tahap 1: pastikan error state menyediakan URL Coba Lagi dengan periode yang diminta
            $this->mock(RekapService::class, function ($mock) {
                $mock->shouldReceive('validatePeriodInput')->andReturn([
                    'valid' => true,
                    'tanggal_mulai' => '2020-05-01',
                    'tanggal_akhir' => '2020-05-31',
                    'errors' => [],
                ]);
                $mock->shouldReceive('getRekapData')->andThrow(new RuntimeException('Temporary DB fault'));
            });

            $failResp = $this->actingAs($fx['admin'])
                ->get('/admin/rekap?tanggal_mulai=2020-05-01&tanggal_akhir=2020-05-31');
            $failResp->assertStatus(500)
                ->assertSee('Coba Lagi')
                ->assertSee('2020-05-01')
                ->assertSee('2020-05-31');

            // Tahap 2: setelah fault hilang, buka ulang URL retry di browser Dusk
            $this->browse(function (Browser $browser) use ($fx, $laporan) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2020-05-01&tanggal_akhir=2020-05-31')
                    ->waitFor('@rekap-table')
                    ->assertMissing('@rekap-error-state')
                    ->within('@rekap-table', function (Browser $table) use ($laporan) {
                        $table->assertSee($laporan->nomor_tiket);
                    });
            });
        } finally {
            $this->cleanupFixture($fx, [$laporan->id]);
        }
    }
}

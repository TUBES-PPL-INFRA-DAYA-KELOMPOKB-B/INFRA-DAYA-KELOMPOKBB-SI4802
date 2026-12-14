<?php

namespace Tests\Browser\PBI37;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * TC37-03 [Normal]
 * Prasyarat: A1 login; D10 tersedia (2 menunggu, 3 diproses, 4 selesai, 1 ditolak)
 * Langkah Pengujian: Terapkan R1 (1–31 Oktober 2026)
 * Input: 2026-10-01 s.d. 2026-10-31
 * Expected Output: Total 10; jumlah status 2, 3, 4, 1; penyelesaian 40%
 */
class TC37_03_RingkasanStatistikDanPersentaseTest extends DuskTestCase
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

    public function test_tc37_03_ringkasan_statistik_dan_persentase(): void
    {
        $fx = $this->createFixture('tc3703');
        $ids = [];
        $statuses = [
            'menunggu_verifikasi', 'menunggu_verifikasi',
            'diproses', 'diproses', 'diproses',
            'selesai', 'selesai', 'selesai', 'selesai',
            'ditolak',
        ];

        // Bersihkan data uji sebelumnya di rentang 2021-10 agar total tepat 10
        LaporanKerusakan::whereBetween('created_at', [
            CarbonImmutable::create(2021, 10, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
            CarbonImmutable::create(2021, 11, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'))->subSecond(),
        ])->delete();

        foreach ($statuses as $i => $status) {
            $ts = CarbonImmutable::create(2021, 10, $i + 1, 10, 0, 0, 'Asia/Jakarta')
                ->setTimezone(config('app.timezone'));
            $ids[] = $this->createLaporan($fx, [
                'nomor_tiket' => sprintf('TC3703-%02d-%s', $i + 1, $fx['suffix']),
                'status' => $status,
                'created_at' => $ts,
                'updated_at' => $ts,
            ])->id;
        }

        try {
            $this->browse(function (Browser $browser) use ($fx) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap')
                    ->waitFor('@form-filter-rekap');

                $browser->script([
                    "document.getElementById('tanggal_mulai').value = '2021-10-01';",
                    "document.getElementById('tanggal_akhir').value = '2021-10-31';",
                ]);

                $browser->click('@btn-terapkan-filter')
                    ->waitFor('@rekap-summary-cards')
                    ->assertSeeIn('@stat-total', '10')
                    ->assertSeeIn('@stat-menunggu', '2')
                    ->assertSeeIn('@stat-diproses', '3')
                    ->assertSeeIn('@stat-selesai', '4')
                    ->assertSeeIn('@stat-ditolak', '1')
                    ->assertSeeIn('@stat-persentase', '40%');
            });
        } finally {
            $this->cleanupFixture($fx, $ids);
        }
    }
}

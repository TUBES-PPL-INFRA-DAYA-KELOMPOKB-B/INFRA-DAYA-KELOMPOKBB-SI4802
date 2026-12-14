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
 * TC37-28 [Normal]
 * Prasyarat: Jumlah selesai menghasilkan pecahan berulang (1 Selesai dari 3 laporan)
 * Langkah Pengujian: Buka rekap
 * Input: Periode dengan 3 laporan (1 selesai, 2 diproses)
 * Expected Output: Persentase tampil 33,33% sesuai pembulatan dua desimal
 */
class TC37_28_PembulatanPersentasePecahanBerulangTest extends DuskTestCase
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

    public function test_tc37_28_pembulatan_persentase_pecahan_berulang(): void
    {
        $fx = $this->createFixture('tc3728');
        $ts = CarbonImmutable::create(2019, 12, 10, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        LaporanKerusakan::whereBetween('created_at', [
            CarbonImmutable::create(2019, 12, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
            CarbonImmutable::create(2020, 1, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'))->subSecond(),
        ])->delete();

        $ids = [
            $this->createLaporan($fx, ['nomor_tiket' => 'TC3728-1-'.$fx['suffix'], 'status' => 'selesai', 'created_at' => $ts])->id,
            $this->createLaporan($fx, ['nomor_tiket' => 'TC3728-2-'.$fx['suffix'], 'status' => 'diproses', 'created_at' => $ts])->id,
            $this->createLaporan($fx, ['nomor_tiket' => 'TC3728-3-'.$fx['suffix'], 'status' => 'diproses', 'created_at' => $ts])->id,
        ];

        try {
            $this->browse(function (Browser $browser) use ($fx) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2019-12-01&tanggal_akhir=2019-12-31')
                    ->waitFor('@rekap-summary-cards')
                    ->assertSeeIn('@stat-total', '3')
                    ->assertSeeIn('@stat-selesai', '1')
                    ->assertSeeIn('@stat-persentase', '33,33%');
            });
        } finally {
            $this->cleanupFixture($fx, $ids);
        }
    }
}

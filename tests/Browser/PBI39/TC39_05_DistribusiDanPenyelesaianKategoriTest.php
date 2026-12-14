<?php

namespace Tests\Browser\PBI39;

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
 * TC39-05 [Normal]
 * Prasyarat: D20 tersedia (10 selesai dari 20)
 * Langkah Pengujian: Periksa distribusi dan penyelesaian
 * Input: R1 (2016-05-01 s.d. 2016-05-31)
 * Expected Output: Nilai distribusi & penyelesaian sesuai; total selesai 10 dari 20 = 50%
 */
class TC39_05_DistribusiDanPenyelesaianKategoriTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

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

        $kecamatan = Kecamatan::orderBy('id')->first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P39',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::where('kecamatan_id', $kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-P39-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::orderBy('id')->first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'bobot_prioritas' => 3,
        ]);

        return compact('admin', 'pimpinan', 'warga', 'petugas', 'kecamatan', 'kelurahan', 'kategori', 'suffix');
    }

    private function createLaporan(array $fx, array $overrides = []): LaporanKerusakan
    {
        $defaultTs = CarbonImmutable::create(2016, 1, 15, 10, 0, 0, 'Asia/Jakarta')
            ->setTimezone(config('app.timezone'));

        $createdAt = $overrides['created_at'] ?? $defaultTs;
        $updatedAt = $overrides['updated_at'] ?? $createdAt;
        unset($overrides['created_at'], $overrides['updated_at']);

        $data = array_merge([
            'nomor_tiket' => 'INFRA-P39-'.strtoupper(uniqid()),
            'warga_id' => $fx['warga']->id,
            'kelurahan_id' => $fx['kelurahan']->id,
            'kategori_id' => $fx['kategori']->id,
            'judul' => 'Laporan Uji PBI-39',
            'deskripsi_kondisi' => 'Deskripsi kondisi kerusakan infrastruktur untuk pengujian otomatis PBI-39.',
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

    private function clearMonth(int $year, int $month): void
    {
        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $end = $start->addMonth()->subSecond();
        LaporanKerusakan::whereBetween('created_at', [$start, $end])->delete();
    }

    private function cleanupFixture(array $fx, array $laporanIds = [], array $kategoriIds = []): void
    {
        if ($laporanIds !== []) {
            LaporanKerusakan::whereIn('id', $laporanIds)->delete();
        }

        if ($kategoriIds !== []) {
            KategoriInfrastruktur::whereIn('id', $kategoriIds)->delete();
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

    public function test_tc39_05_distribusi_dan_penyelesaian_kategori(): void
    {
        $fx = $this->createFixture('tc3905');
        $this->clearMonth(2016, 5);
        $ts = CarbonImmutable::create(2016, 5, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $kA = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3905-A-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $kB = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3905-B-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $ids = [];

        for ($i = 0; $i < 10; $i++) {
            $ids[] = $this->createLaporan($fx, ['kategori_id' => $kA->id, 'status' => $i < 6 ? 'selesai' : 'diproses', 'created_at' => $ts->addMinutes($i)])->id;
            $ids[] = $this->createLaporan($fx, ['kategori_id' => $kB->id, 'status' => $i < 4 ? 'selesai' : 'diproses', 'created_at' => $ts->addMinutes(20 + $i)])->id;
        }

        try {
            $this->browse(function (Browser $browser) use ($fx, $kA, $kB) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap-kategori?tanggal_mulai=2016-05-01&tanggal_akhir=2016-05-31')
                    ->waitFor('@rekap-kategori-table')
                    ->assertSeeIn('@overall-total', '20')
                    ->assertSeeIn('@overall-selesai', '10')
                    ->assertSeeIn('@overall-persentase', '50%')
                    ->assertSeeIn('@cell-distribusi-'.$kA->id, '50%')
                    ->assertSeeIn('@cell-penyelesaian-'.$kA->id, '60%')
                    ->assertSeeIn('@cell-distribusi-'.$kB->id, '50%')
                    ->assertSeeIn('@cell-penyelesaian-'.$kB->id, '40%');
            });
        } finally {
            $this->cleanupFixture($fx, $ids, [$kA->id, $kB->id]);
        }
    }
}

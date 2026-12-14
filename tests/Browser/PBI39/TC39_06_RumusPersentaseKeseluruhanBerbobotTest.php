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
 * TC39-06 [Normal]
 * Prasyarat: Kategori A: 1/1 selesai; Kategori B: 0/9 selesai
 * Langkah Pengujian: Uji persentase keseluruhan
 * Input: A (1/1 selesai) dan B (0/9 selesai)
 * Expected Output: Penyelesaian keseluruhan 10%, bukan rata-rata sederhana 50%
 */
class TC39_06_RumusPersentaseKeseluruhanBerbobotTest extends DuskTestCase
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

    public function test_tc39_06_rumus_persentase_keseluruhan_berbobot(): void
    {
        $fx = $this->createFixture('tc3906');
        $this->clearMonth(2016, 6);
        $ts = CarbonImmutable::create(2016, 6, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $kA = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3906-A-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $kB = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3906-B-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $ids = [$this->createLaporan($fx, ['kategori_id' => $kA->id, 'status' => 'selesai', 'created_at' => $ts])->id];
        for ($i = 0; $i < 9; $i++) {
            $ids[] = $this->createLaporan($fx, ['kategori_id' => $kB->id, 'status' => 'diproses', 'created_at' => $ts->addMinutes($i + 1)])->id;
        }

        try {
            $this->browse(function (Browser $browser) use ($fx, $kA, $kB) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap-kategori?tanggal_mulai=2016-06-01&tanggal_akhir=2016-06-30')
                    ->waitFor('@rekap-kategori-table')
                    ->assertSeeIn('@overall-persentase', '10%')
                    ->assertSeeIn('@cell-penyelesaian-'.$kA->id, '100%')
                    ->assertSeeIn('@cell-penyelesaian-'.$kB->id, '0%');
            });
        } finally {
            $this->cleanupFixture($fx, $ids, [$kA->id, $kB->id]);
        }
    }
}

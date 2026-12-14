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
 * TC39-17 [Normal]
 * Prasyarat: K1 memiliki laporan di dalam dan luar R1
 * Langkah Pengujian: Pilih Lihat Laporan K1
 * Input: K1; R1 (2015-04-01 s.d. 2015-04-30)
 * Expected Output: Hanya laporan K1 dalam R1 tampil
 */
class TC39_17_LihatLaporanHanyaKategoriDanPeriodeTerpilihTest extends DuskTestCase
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

    public function test_tc39_17_lihat_laporan_hanya_kategori_dan_periode_terpilih(): void
    {
        $fx = $this->createFixture('tc3917');
        $this->clearMonth(2015, 4);
        $tz = config('app.timezone');
        $k1 = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3917-K1-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $k2 = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3917-K2-'.$fx['suffix'], 'bobot_prioritas' => 1]);

        $inK1 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3917-IN-'.$fx['suffix'], 'kategori_id' => $k1->id, 'created_at' => CarbonImmutable::create(2015, 4, 15, 9, 0, 0, 'Asia/Jakarta')->setTimezone($tz)]);
        $outK1 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3917-OUT-'.$fx['suffix'], 'kategori_id' => $k1->id, 'created_at' => CarbonImmutable::create(2015, 3, 15, 9, 0, 0, 'Asia/Jakarta')->setTimezone($tz)]);
        $inK2 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3917-K2-'.$fx['suffix'], 'kategori_id' => $k2->id, 'created_at' => CarbonImmutable::create(2015, 4, 15, 9, 0, 0, 'Asia/Jakarta')->setTimezone($tz)]);

        try {
            $this->browse(function (Browser $browser) use ($fx, $k1, $inK1, $outK1, $inK2) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap-kategori?tanggal_mulai=2015-04-01&tanggal_akhir=2015-04-30')
                    ->click('@btn-lihat-laporan-'.$k1->id)
                    ->waitFor('@rekap-kategori-detail-table')
                    ->within('@rekap-kategori-detail-table', function (Browser $table) use ($inK1, $outK1, $inK2) {
                        $table->assertSee($inK1->nomor_tiket)
                            ->assertDontSee($outK1->nomor_tiket)
                            ->assertDontSee($inK2->nomor_tiket);
                    });
            });
        } finally {
            $this->cleanupFixture($fx, [$inK1->id, $outK1->id, $inK2->id], [$k1->id, $k2->id]);
        }
    }
}

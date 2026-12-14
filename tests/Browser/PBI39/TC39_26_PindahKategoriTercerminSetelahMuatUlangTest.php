<?php

namespace Tests\Browser\PBI39;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * TC39-26 [Normal]
 * Prasyarat: Satu laporan dipindah kategori melalui fixture
 * Langkah Pengujian: Muat ulang rekapitulasi
 * Input: K1 menjadi K2
 * Expected Output: Total K1 turun satu; K2 naik satu; total keseluruhan tetap
 */
class TC39_26_PindahKategoriTercerminSetelahMuatUlangTest extends DuskTestCase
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

    public function test_tc39_26_pindah_kategori_tercermin_setelah_muat_ulang(): void
    {
        $fx = $this->createFixture('tc3926');
        $this->clearMonth(2014, 10);
        $k1 = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3926-K1-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $k2 = KategoriInfrastruktur::create(['nama_kategori' => 'Uji3926-K2-'.$fx['suffix'], 'bobot_prioritas' => 1]);
        $laporan = $this->createLaporan($fx, [
            'kategori_id' => $k1->id,
            'created_at' => CarbonImmutable::create(2014, 10, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        try {
            $this->browse(function (Browser $browser) use ($fx, $k1, $k2, $laporan) {
                $url = '/admin/rekap-kategori?tanggal_mulai=2014-10-01&tanggal_akhir=2014-10-31';
                $browser->loginAs($fx['admin'])
                    ->visit($url)
                    ->waitFor('@rekap-kategori-table')
                    ->assertSeeIn('@cell-total-'.$k1->id, '1')
                    ->assertSeeIn('@cell-total-'.$k2->id, '0');

                DB::table('laporan_kerusakan')->where('id', $laporan->id)->update(['kategori_id' => $k2->id]);

                $browser->visit($url)
                    ->waitFor('@rekap-kategori-table')
                    ->assertSeeIn('@cell-total-'.$k1->id, '0')
                    ->assertSeeIn('@cell-total-'.$k2->id, '1')
                    ->assertSeeIn('@overall-total', '1');
            });
        } finally {
            $this->cleanupFixture($fx, [$laporan->id], [$k1->id, $k2->id]);
        }
    }
}

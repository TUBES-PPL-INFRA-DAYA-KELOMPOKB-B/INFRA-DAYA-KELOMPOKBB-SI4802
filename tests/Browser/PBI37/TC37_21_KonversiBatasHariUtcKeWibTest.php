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
 * TC37-21 [Normal]
 * Prasyarat: Timestamp di sekitar pergantian hari WIB (00:00 WIB = 17:00 UTC hari sebelumnya)
 * Langkah Pengujian: Terapkan periode WIB pada data batas hari
 * Input: 2020-07-10 s.d. 2020-07-10 (WIB)
 * Expected Output: Hasil sesuai tanggal lokal WIB setelah konversi
 */
class TC37_21_KonversiBatasHariUtcKeWibTest extends DuskTestCase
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

    public function test_tc37_21_konversi_batas_hari_utc_ke_wib(): void
    {
        $fx = $this->createFixture('tc3721');
        $tz = config('app.timezone');

        // 2020-07-09 16:59:59 UTC == 2020-07-09 23:59:59 WIB (harus di LUAR 10 Juli WIB)
        $beforeWib = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3721-OUT-'.$fx['suffix'],
            'created_at' => CarbonImmutable::create(2020, 7, 9, 16, 59, 59, 'UTC')->setTimezone($tz),
        ]);
        // 2020-07-09 17:00:00 UTC == 2020-07-10 00:00:00 WIB (harus di DALAM 10 Juli WIB)
        $insideWib = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3721-IN-'.$fx['suffix'],
            'created_at' => CarbonImmutable::create(2020, 7, 9, 17, 0, 0, 'UTC')->setTimezone($tz),
        ]);

        try {
            $this->browse(function (Browser $browser) use ($fx, $beforeWib, $insideWib) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2020-07-10&tanggal_akhir=2020-07-10')
                    ->waitFor('@rekap-table')
                    ->within('@rekap-table', function (Browser $table) use ($beforeWib, $insideWib) {
                        $table->assertSee($insideWib->nomor_tiket)
                            ->assertDontSee($beforeWib->nomor_tiket);
                    });
            });
        } finally {
            $this->cleanupFixture($fx, [$beforeWib->id, $insideWib->id]);
        }
    }
}

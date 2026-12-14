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
 * TC37-04 [Normal]
 * Prasyarat: L1 (awal periode), L2 (akhir periode), L3 (sebelum awal), L4 (sesudah akhir) tersedia
 * Langkah Pengujian: Terapkan R1
 * Input: 2021-09-01 s.d. 2021-09-30 (WIB)
 * Expected Output: L1 dan L2 masuk; L3 dan L4 tidak masuk
 */
class TC37_04_BatasPeriodeL1SampaiL4Test extends DuskTestCase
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

    public function test_tc37_04_batas_periode_l1_sampai_l4(): void
    {
        $fx = $this->createFixture('tc3704');
        $tz = config('app.timezone');

        $l1 = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3704-L1-'.$fx['suffix'],
            'created_at' => CarbonImmutable::create(2021, 9, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone($tz),
        ]);
        $l2 = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3704-L2-'.$fx['suffix'],
            'created_at' => CarbonImmutable::create(2021, 9, 30, 23, 59, 59, 'Asia/Jakarta')->setTimezone($tz),
        ]);
        $l3 = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3704-L3-'.$fx['suffix'],
            'created_at' => CarbonImmutable::create(2021, 8, 31, 23, 59, 59, 'Asia/Jakarta')->setTimezone($tz),
        ]);
        $l4 = $this->createLaporan($fx, [
            'nomor_tiket' => 'TC3704-L4-'.$fx['suffix'],
            'created_at' => CarbonImmutable::create(2021, 10, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone($tz),
        ]);

        try {
            $this->browse(function (Browser $browser) use ($fx, $l1, $l2, $l3, $l4) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2021-09-01&tanggal_akhir=2021-09-30')
                    ->waitFor('@rekap-table')
                    ->within('@rekap-table', function (Browser $table) use ($l1, $l2, $l3, $l4) {
                        $table->assertSee($l1->nomor_tiket)
                            ->assertSee($l2->nomor_tiket)
                            ->assertDontSee($l3->nomor_tiket)
                            ->assertDontSee($l4->nomor_tiket);
                    });
            });
        } finally {
            $this->cleanupFixture($fx, [$l1->id, $l2->id, $l3->id, $l4->id]);
        }
    }
}

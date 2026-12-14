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
 * TC37-13 [Normal]
 * Prasyarat: A1 login; laporan tersedia pada halaman 2 periode uji
 * Langkah Pengujian: Pilih Lihat Detail -> Kembali ke Rekap
 * Input: ID laporan
 * Expected Output: Detail tepat; periode dan halaman sebelumnya dipertahankan
 */
class TC37_13_DetailLaporanDanKembaliKeRekapTest extends DuskTestCase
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

    public function test_tc37_13_detail_laporan_dan_kembali_ke_rekap(): void
    {
        $fx = $this->createFixture('tc3713');
        $ids = [];

        LaporanKerusakan::whereBetween('created_at', [
            CarbonImmutable::create(2021, 2, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
            CarbonImmutable::create(2021, 3, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'))->subSecond(),
        ])->delete();

        // Buat 22 laporan di Feb 2021 agar halaman 2 ada
        $target = null;
        for ($i = 1; $i <= 22; $i++) {
            $ts = CarbonImmutable::create(2021, 2, $i, 10, 0, 0, 'Asia/Jakarta')
                ->setTimezone(config('app.timezone'));
            $row = $this->createLaporan($fx, [
                'nomor_tiket' => sprintf('TC3713-%02d-%s', $i, $fx['suffix']),
                'judul' => sprintf('Judul Uji Detail %02d %s', $i, $fx['suffix']),
                'created_at' => $ts,
            ]);
            $ids[] = $row->id;
            if ($i === 1) {
                $target = $row; // Paling lama -> berada di halaman 2
            }
        }

        try {
            $this->browse(function (Browser $browser) use ($fx, $target) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2021-02-01&tanggal_akhir=2021-02-28&page=2')
                    ->waitFor('@btn-detail-'.$target->id)
                    ->click('@btn-detail-'.$target->id)
                    ->waitFor('@detail-nomor-tiket')
                    ->assertSeeIn('@detail-nomor-tiket', $target->nomor_tiket)
                    ->assertSeeIn('@detail-judul', $target->judul)
                    ->click('@btn-kembali-rekap')
                    ->waitFor('@rekap-table')
                    ->assertInputValue('#tanggal_mulai', '2021-02-01')
                    ->assertInputValue('#tanggal_akhir', '2021-02-28')
                    ->assertQueryStringHas('page', '2');
            });
        } finally {
            $this->cleanupFixture($fx, $ids);
        }
    }
}

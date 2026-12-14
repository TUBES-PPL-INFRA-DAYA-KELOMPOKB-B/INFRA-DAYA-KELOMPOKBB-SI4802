<?php

namespace Tests\Browser\PBI38;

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
 * TC38-21 [Normal]
 * Prasyarat: Permintaan ekspor masih berjalan
 * Langkah Pengujian: Klik Unduh kembali
 * Input: Klik berulang
 * Expected Output: Tombol tidak aktif; UI tidak membuat permintaan tambahan
 */
class TC38_21_CegahKlikUnduhBerulangSaatProsesTest extends DuskTestCase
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

        $kecamatan1 = Kecamatan::orderBy('id')->first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P38-1',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kecamatan2 = Kecamatan::where('id', '!=', $kecamatan1->id)->orderBy('id')->first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P38-2',
            'nama_kecamatan' => 'Cidadap',
        ]);

        $kelurahan1 = Kelurahan::where('kecamatan_id', $kecamatan1->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan1->id,
            'kode_kelurahan' => 'BDG-P38-1A',
            'nama_kelurahan' => 'Dago',
        ]);

        $kelurahan2 = Kelurahan::where('kecamatan_id', $kecamatan2->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan2->id,
            'kode_kelurahan' => 'BDG-P38-2A',
            'nama_kelurahan' => 'Ciumbuleuit',
        ]);

        $kategori1 = KategoriInfrastruktur::orderBy('id')->first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'bobot_prioritas' => 3,
        ]);

        $kategori2 = KategoriInfrastruktur::where('id', '!=', $kategori1->id)->orderBy('id')->first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase',
            'bobot_prioritas' => 2,
        ]);

        return compact('admin', 'pimpinan', 'warga', 'petugas', 'kecamatan1', 'kecamatan2', 'kelurahan1', 'kelurahan2', 'kategori1', 'kategori2', 'suffix');
    }

    private function createLaporan(array $fx, array $overrides = []): LaporanKerusakan
    {
        $defaultTs = CarbonImmutable::create(2022, 1, 15, 10, 0, 0, 'Asia/Jakarta')
            ->setTimezone(config('app.timezone'));

        $createdAt = $overrides['created_at'] ?? $defaultTs;
        $updatedAt = $overrides['updated_at'] ?? $createdAt;
        unset($overrides['created_at'], $overrides['updated_at']);

        $data = array_merge([
            'nomor_tiket' => 'INFRA-P38-'.strtoupper(uniqid()),
            'warga_id' => $fx['warga']->id,
            'kelurahan_id' => $fx['kelurahan1']->id,
            'kategori_id' => $fx['kategori1']->id,
            'judul' => 'Laporan Uji PBI-38',
            'deskripsi_kondisi' => 'Deskripsi kondisi kerusakan infrastruktur untuk pengujian otomatis PBI-38.',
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

    private function loadSpreadsheet(string $xlsxBytes): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pbi38_xlsx_');
        file_put_contents($tmp, $xlsxBytes);
        try {
            return \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
        } finally {
            @unlink($tmp);
        }
    }

    private function extractPdfText(string $pdfBytes): string
    {
        // Fallback sederhana: ekstrak teks dari konten PDF atau gunakan view render jika perlu
        $text = '';
        if (preg_match_all('/\(([^()]*?)\)/s', $pdfBytes, $matches)) {
            $text = implode(' ', $matches[1]);
        }
        return $text;
    }

    public function test_tc38_21_cegah_klik_unduh_berulang_saat_proses(): void
    {
        $fx = $this->createFixture('tc3821');

        try {
            $this->browse(function (Browser $browser) use ($fx) {
                $browser->loginAs($fx['admin'])
                    ->visit('/admin/rekap?tanggal_mulai=2018-05-01&tanggal_akhir=2018-05-31')
                    ->waitFor('@btn-open-export-dialog')
                    ->click('@btn-open-export-dialog')
                    ->waitFor('@export-dialog');

                // Tahan fetch pertama untuk memverifikasi tombol disabled & tidak ada duplikasi request
                $browser->script([
                    'window.__exportFetchCount = 0;',
                    'window.__origFetch = window.fetch;',
                    'window.fetch = function(url, opts) {
                        if (String(url).includes("/rekap/ekspor")) {
                            window.__exportFetchCount++;
                            return new Promise(() => {});
                        }
                        return window.__origFetch(url, opts);
                    };',
                ]);

                $browser->click('@btn-export-unduh')
                    ->waitFor('@export-loading-indicator')
                    ->assertDisabled('@btn-export-unduh');

                // Coba klik lagi via JS
                $browser->script(['document.querySelector(\'[dusk="btn-export-unduh"]\').click();']);
                $count = $browser->script('return window.__exportFetchCount;')[0];
                $this->assertSame(1, $count);
            });
        } finally {
            $this->cleanupFixture($fx);
        }
    }
}

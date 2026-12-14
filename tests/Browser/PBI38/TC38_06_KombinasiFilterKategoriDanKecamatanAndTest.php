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
 * TC38-06 [Normal]
 * Prasyarat: D memuat K1/K2 dan C1/C2
 * Langkah Pengujian: Ekspor memakai kategori saja, kecamatan saja, lalu kombinasi K1+C1
 * Input: K1; C1; K1+C1
 * Expected Output: Hasil sesuai setiap filter; kombinasi memakai AND
 */
class TC38_06_KombinasiFilterKategoriDanKecamatanAndTest extends DuskTestCase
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

    public function test_tc38_06_kombinasi_filter_kategori_dan_kecamatan_and(): void
    {
        $fx = $this->createFixture('tc3806');
        $this->clearMonth(2022, 6);
        $ts = CarbonImmutable::create(2022, 6, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $rK1C1 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3806-K1C1-'.$fx['suffix'], 'kategori_id' => $fx['kategori1']->id, 'kelurahan_id' => $fx['kelurahan1']->id, 'created_at' => $ts]);
        $rK1C2 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3806-K1C2-'.$fx['suffix'], 'kategori_id' => $fx['kategori1']->id, 'kelurahan_id' => $fx['kelurahan2']->id, 'created_at' => $ts]);
        $rK2C1 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3806-K2C1-'.$fx['suffix'], 'kategori_id' => $fx['kategori2']->id, 'kelurahan_id' => $fx['kelurahan1']->id, 'created_at' => $ts]);
        $rK2C2 = $this->createLaporan($fx, ['nomor_tiket' => 'TC3806-K2C2-'.$fx['suffix'], 'kategori_id' => $fx['kategori2']->id, 'kelurahan_id' => $fx['kelurahan2']->id, 'created_at' => $ts]);

        $getTickets = function (string $query) use ($fx): array {
            $resp = $this->actingAs($fx['admin'])->get('/admin/rekap/ekspor?tanggal_mulai=2022-06-01&tanggal_akhir=2022-06-30&format=xlsx&'.$query);
            $resp->assertOk();
            $sheet = $this->loadSpreadsheet($resp->getContent())->getSheetByName('Data Laporan');
            $tickets = [];
            for ($r = 2; $r <= $sheet->getHighestRow(); $r++) {
                $val = trim((string) $sheet->getCell("B{$r}")->getValue());
                if ($val !== '') {
                    $tickets[] = $val;
                }
            }
            return $tickets;
        };

        try {
            $onlyK1 = $getTickets('kategori_id='.$fx['kategori1']->id);
            $this->assertEqualsCanonicalizing([$rK1C1->nomor_tiket, $rK1C2->nomor_tiket], $onlyK1);

            $onlyC1 = $getTickets('kecamatan_id='.$fx['kecamatan1']->id);
            $this->assertEqualsCanonicalizing([$rK1C1->nomor_tiket, $rK2C1->nomor_tiket], $onlyC1);

            $both = $getTickets('kategori_id='.$fx['kategori1']->id.'&kecamatan_id='.$fx['kecamatan1']->id);
            $this->assertSame([$rK1C1->nomor_tiket], $both);
        } finally {
            $this->cleanupFixture($fx, [$rK1C1->id, $rK1C2->id, $rK2C1->id, $rK2C2->id]);
        }
    }
}

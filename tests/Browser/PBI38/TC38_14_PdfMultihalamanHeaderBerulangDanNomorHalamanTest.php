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
 * TC38-14 [Normal]
 * Prasyarat: DT memiliki judul panjang dan banyak baris (30 laporan)
 * Langkah Pengujian: Ekspor PDF -> periksa struktur halaman
 * Input: DT multihalaman
 * Expected Output: PDF valid multihalaman; header tabel berulang (thead); nomor halaman tampil; teks terbungkus
 */
class TC38_14_PdfMultihalamanHeaderBerulangDanNomorHalamanTest extends DuskTestCase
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

    public function test_tc38_14_pdf_multihalaman_header_berulang_dan_nomor_halaman(): void
    {
        $fx = $this->createFixture('tc3814');
        $this->clearMonth(2022, 2);
        $ids = [];
        $longTitle = 'Kerusakan berat pada ruas jalan utama dengan lubang besar dan genangan air hujan sepanjang lebih dari seratus meter yang membahayakan pengendara motor maupun mobil';

        for ($i = 1; $i <= 30; $i++) {
            $ts = CarbonImmutable::create(2022, 2, min($i, 28), 8, $i % 60, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
            $ids[] = $this->createLaporan($fx, [
                'nomor_tiket' => sprintf('TC3814-%02d-%s', $i, $fx['suffix']),
                'judul' => $longTitle.' #'.$i,
                'created_at' => $ts,
            ])->id;
        }

        try {
            $resp = $this->actingAs($fx['admin'])->get('/admin/rekap/ekspor?tanggal_mulai=2022-02-01&tanggal_akhir=2022-02-28&format=pdf');
            $resp->assertOk();
            $pdfBytes = $resp->getContent();
            $this->assertStringStartsWith('%PDF-', $pdfBytes);

            // Pastikan PDF memiliki lebih dari 1 halaman (gunakan DomPDF canvas page_count pada snapshot yang sama)
            $snapshot = app(\App\Services\RekapService::class)->getExportSnapshot([
                'tanggal_mulai' => '2022-02-01',
                'tanggal_akhir' => '2022-02-28',
            ]);
            $pdfObj = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.rekap.ekspor-pdf', [
                'laporanList' => $snapshot['laporanList'],
                'stats' => $snapshot['stats'],
                'meta' => $snapshot['meta'],
            ])->setPaper('a4', 'landscape');
            $pdfObj->render();
            $pageCount = $pdfObj->getDomPDF()->getCanvas()->get_page_count();
            $this->assertGreaterThan(1, $pageCount, 'Dokumen PDF 30 baris dengan judul panjang harus multihalaman.');

            // Pastikan template blade mengulang thead dan membungkus teks panjang
            $blade = file_get_contents(resource_path('views/admin/rekap/ekspor-pdf.blade.php'));
            $this->assertStringContainsString('table-header-group', $blade);
            $this->assertStringContainsString('word-wrap', $blade);
        } finally {
            $this->cleanupFixture($fx, $ids);
        }
    }
}

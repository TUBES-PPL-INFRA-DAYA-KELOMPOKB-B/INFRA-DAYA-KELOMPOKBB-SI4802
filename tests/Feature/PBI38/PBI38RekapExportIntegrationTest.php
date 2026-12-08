<?php

namespace Tests\Feature\PBI38;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\RekapExportService;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;

class PBI38RekapExportIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    protected RekapService $rekapService;

    protected RekapExportService $exportService;

    protected User $warga;

    protected Kecamatan $kecCoblong;

    protected Kecamatan $kecCicendo;

    protected Kelurahan $kelDago;

    protected Kelurahan $kelPasirkaliki;

    protected KategoriInfrastruktur $katJalan;

    protected KategoriInfrastruktur $katDrainase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rekapService = app(RekapService::class);
        $this->exportService = app(RekapExportService::class);

        $this->warga = User::factory()->create([
            'name' => 'Pelapor Rahasia PBI38',
            'email' => 'rahasia.pbi38@example.test',
            'phone' => '081200009999',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->kecCoblong = Kecamatan::factory()->create(['nama_kecamatan' => 'Coblong']);
        $this->kecCicendo = Kecamatan::factory()->create(['nama_kecamatan' => 'Cicendo']);

        $this->kelDago = Kelurahan::factory()->create([
            'kecamatan_id' => $this->kecCoblong->id,
            'nama_kelurahan' => 'Dago',
        ]);
        $this->kelPasirkaliki = Kelurahan::factory()->create([
            'kecamatan_id' => $this->kecCicendo->id,
            'nama_kelurahan' => 'Pasirkaliki',
        ]);

        $this->katJalan = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $this->katDrainase = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Drainase']);
    }

    protected function createLaporan(array $overrides = []): LaporanKerusakan
    {
        return LaporanKerusakan::factory()->create(array_merge([
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelDago->id,
            'kategori_id' => $this->katJalan->id,
        ], $overrides));
    }

    /**
     * TC38-03, TC38-04, TC38-05, TC38-06, TC38-12, TC38-13, TC38-31:
     * 25 laporan lintas halaman diekspor seluruhnya, AND filter bekerja, PDF & XLSX konsisten.
     */
    public function test_export_snapshot_and_both_formats_are_consistent_for_25_reports_and_and_filters(): void
    {
        $sameTs = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        // 15 laporan di Coblong + Jalan Rusak (created_at bervariasi, dua di antaranya timestamp sama)
        for ($i = 1; $i <= 15; $i++) {
            $this->createLaporan([
                'nomor_tiket' => sprintf('INFRA-K1C1-%02d', $i),
                'kelurahan_id' => $this->kelDago->id,
                'kategori_id' => $this->katJalan->id,
                'status' => $i <= 6 ? 'selesai' : ($i <= 12 ? 'diproses' : 'ditolak'),
                'created_at' => $i <= 2 ? $sameTs : $sameTs->addMinutes($i),
            ]);
        }

        // 10 laporan di Cicendo + Drainase
        for ($i = 1; $i <= 10; $i++) {
            $this->createLaporan([
                'nomor_tiket' => sprintf('INFRA-K2C2-%02d', $i),
                'kelurahan_id' => $this->kelPasirkaliki->id,
                'kategori_id' => $this->katDrainase->id,
                'status' => $i <= 4 ? 'selesai' : 'menunggu_verifikasi',
                'created_at' => $sameTs->addHours(1)->addMinutes($i),
            ]);
        }

        // Laporan di luar periode (1 Nov 00:00 WIB) -> tidak masuk R1 (TC38-07)
        $this->createLaporan([
            'nomor_tiket' => 'INFRA-NOV-OUT',
            'created_at' => CarbonImmutable::create(2026, 11, 1, 0, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        // 1. Ekspor Semua (25 laporan > 20 per halaman)
        $allSnapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]);

        $this->assertCount(25, $allSnapshot['laporanList']);
        $this->assertSame(25, $allSnapshot['stats']['total']);
        $this->assertSame(10, $allSnapshot['stats']['selesai']);
        $this->assertSame(6, $allSnapshot['stats']['diproses']);
        $this->assertSame(6, $allSnapshot['stats']['menunggu']);
        $this->assertSame(3, $allSnapshot['stats']['ditolak']);
        $this->assertSame('40%', $allSnapshot['stats']['persentase_label']);

        // Verifikasi urutan created_at DESC, id DESC dan tidak ada duplikasi (TC38-31)
        $ids = $allSnapshot['laporanList']->pluck('id')->all();
        $this->assertCount(25, array_unique($ids));
        $sameTimeItems = $allSnapshot['laporanList']->whereIn('nomor_tiket', ['INFRA-K1C1-01', 'INFRA-K1C1-02'])->values();
        $this->assertSame('INFRA-K1C1-02', $sameTimeItems[0]->nomor_tiket);
        $this->assertSame('INFRA-K1C1-01', $sameTimeItems[1]->nomor_tiket);

        // 2. Ekspor Kombinasi AND: katJalan + kecCoblong -> tepat 15 laporan
        $filteredSnapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => $this->katJalan->id,
            'kecamatan_id' => $this->kecCoblong->id,
        ]);
        $this->assertCount(15, $filteredSnapshot['laporanList']);
        $this->assertSame(15, $filteredSnapshot['stats']['total']);
        $this->assertSame('40%', $filteredSnapshot['stats']['persentase_label']);

        $pdfDoc = $this->exportService->generateDocument($filteredSnapshot, 'pdf');
        $xlsxDoc = $this->exportService->generateDocument($filteredSnapshot, 'xlsx');

        $this->assertStringStartsWith('%PDF-', $pdfDoc['bytes']);
        $this->assertStringStartsWith('PK', $xlsxDoc['bytes']);

        // Verifikasi isi XLSX via PhpSpreadsheet IOFactory
        $tmpXlsx = sys_get_temp_dir().'/pbi38_check_'.uniqid().'.xlsx';
        file_put_contents($tmpXlsx, $xlsxDoc['bytes']);
        try {
            $spreadsheet = IOFactory::load($tmpXlsx);
            $this->assertSame(['Ringkasan', 'Data Laporan'], $spreadsheet->getSheetNames());

            $dataSheet = $spreadsheet->getSheetByName('Data Laporan');
            $exportedTickets = [];
            for ($row = 2; $row <= 16; $row++) {
                $exportedTickets[] = $dataSheet->getCell("B{$row}")->getValue();
            }
            $this->assertSame($filteredSnapshot['laporanList']->pluck('nomor_tiket')->all(), $exportedTickets);
        } finally {
            @unlink($tmpXlsx);
        }
    }

    /**
     * TC38-15, TC38-16, TC38-17, TC38-19, TC38-30:
     * Formula injection protection, leading-zero preservation, tipe sel numerik vs teks, karakter khusus, no PII.
     */
    public function test_xlsx_cell_types_preserve_numeric_summary_leading_zeros_and_formula_like_text(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 20, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $this->createLaporan([
            'nomor_tiket' => '000123',
            'judul' => '=1+1',
            'status' => 'selesai',
            'created_at' => $ts,
        ]);
        $this->createLaporan([
            'nomor_tiket' => 'INFRA-SPEC-02',
            'judul' => '+SUM(1,1) Jalan Café & Jembatan — 100%',
            'status' => 'diproses',
            'created_at' => $ts->addMinute(),
        ]);
        $this->createLaporan([
            'nomor_tiket' => 'INFRA-XSS-03',
            'judul' => '{{@SUM(1,1)}} <script>alert("xss")</script>',
            'status' => 'ditolak',
            'created_at' => $ts->addMinutes(2),
        ]);

        $snapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]);

        $xlsxDoc = $this->exportService->generateDocument($snapshot, 'xlsx');
        $pdfDoc = $this->exportService->generateDocument($snapshot, 'pdf');

        // Periksa PDF tidak mengandung PII & membungkus/escape teks
        $this->assertStringNotContainsString('rahasia.pbi38@example.test', $pdfDoc['bytes']);
        $this->assertStringNotContainsString('081200009999', $pdfDoc['bytes']);
        $this->assertStringNotContainsString('Pelapor Rahasia PBI38', $pdfDoc['bytes']);

        $tmpXlsx = sys_get_temp_dir().'/pbi38_types_'.uniqid().'.xlsx';
        file_put_contents($tmpXlsx, $xlsxDoc['bytes']);
        try {
            $spreadsheet = IOFactory::load($tmpXlsx);

            // 1. Cek sheet Ringkasan: angka ringkasan adalah DataType::TYPE_NUMERIC
            $ringkasan = $spreadsheet->getSheetByName('Ringkasan');
            $this->assertNotNull($ringkasan);
            $this->assertSame(DataType::TYPE_NUMERIC, $ringkasan->getCell('B12')->getDataType());
            $this->assertSame(3, (int) $ringkasan->getCell('B12')->getValue()); // Total Laporan
            $this->assertSame(DataType::TYPE_NUMERIC, $ringkasan->getCell('B15')->getDataType());
            $this->assertSame(1, (int) $ringkasan->getCell('B15')->getValue()); // Selesai
            $this->assertSame('33,33%', $ringkasan->getCell('B17')->getValue());

            // 2. Cek sheet Data Laporan: nomor tiket nol di depan & teks mirip formula ber-DataType::TYPE_STRING
            $dataSheet = $spreadsheet->getSheetByName('Data Laporan');
            $this->assertNotNull($dataSheet);

            // Baris 2 (terbaru: INFRA-XSS-03), Baris 3 (+SUM), Baris 4 (=1+1 & 000123)
            $this->assertSame(DataType::TYPE_NUMERIC, $dataSheet->getCell('A2')->getDataType());
            $this->assertSame(DataType::TYPE_STRING, $dataSheet->getCell('D2')->getDataType());
            $this->assertSame('{{@SUM(1,1)}} <script>alert("xss")</script>', $dataSheet->getCell('D2')->getValue());

            $this->assertSame(DataType::TYPE_STRING, $dataSheet->getCell('D3')->getDataType());
            $this->assertSame('+SUM(1,1) Jalan Café & Jembatan — 100%', $dataSheet->getCell('D3')->getValue());

            $this->assertSame(DataType::TYPE_STRING, $dataSheet->getCell('B4')->getDataType());
            $this->assertSame('000123', $dataSheet->getCell('B4')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $dataSheet->getCell('D4')->getDataType());
            $this->assertSame('=1+1', $dataSheet->getCell('D4')->getValue());

            // Pastikan tidak ada PII di seluruh sheet
            $allText = json_encode($dataSheet->toArray()).json_encode($ringkasan->toArray());
            $this->assertStringNotContainsString('rahasia.pbi38@example.test', $allText);
            $this->assertStringNotContainsString('081200009999', $allText);
            $this->assertStringNotContainsString('Pelapor Rahasia PBI38', $allText);
        } finally {
            @unlink($tmpXlsx);
        }
    }

    /**
     * TC38-11: Hasil tanpa data menghasilkan dokumen PDF & XLSX valid dengan total 0, "—", dan keterangan kosong.
     */
    public function test_empty_result_produces_valid_pdf_and_xlsx_with_em_dash_and_empty_note(): void
    {
        $snapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-31',
        ]);

        $this->assertSame(0, $snapshot['stats']['total']);
        $this->assertSame('—', $snapshot['stats']['persentase_label']);

        $pdfDoc = $this->exportService->generateDocument($snapshot, 'pdf');
        $xlsxDoc = $this->exportService->generateDocument($snapshot, 'xlsx');

        $this->assertStringStartsWith('%PDF-', $pdfDoc['bytes']);
        $this->assertStringStartsWith('PK', $xlsxDoc['bytes']);

        $tmpXlsx = sys_get_temp_dir().'/pbi38_empty_'.uniqid().'.xlsx';
        file_put_contents($tmpXlsx, $xlsxDoc['bytes']);
        try {
            $spreadsheet = IOFactory::load($tmpXlsx);
            $ringkasan = $spreadsheet->getSheetByName('Ringkasan');
            $dataSheet = $spreadsheet->getSheetByName('Data Laporan');

            $this->assertSame(0, (int) $ringkasan->getCell('B12')->getValue());
            $this->assertSame('—', $ringkasan->getCell('B17')->getValue());
            $this->assertSame('Tidak ada laporan sesuai filter', $ringkasan->getCell('B19')->getValue());
            $this->assertSame('Tidak ada laporan sesuai filter', $dataSheet->getCell('A2')->getValue());
        } finally {
            @unlink($tmpXlsx);
        }
    }

    /**
     * TC38-28: Referensi wilayah/kategori hilang tetap masuk pada ekspor Semua, dan tidak cocok filter spesifik.
     */
    public function test_missing_references_appear_on_semua_and_are_excluded_on_specific_filter(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 15, 11, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $orphan = $this->createLaporan(['nomor_tiket' => 'INFRA-DX-001', 'status' => 'diproses', 'created_at' => $ts]);

        Schema::disableForeignKeyConstraints();
        DB::table('laporan_kerusakan')->where('id', $orphan->id)->update([
            'kelurahan_id' => 999999,
            'kategori_id' => 999999,
        ]);
        Schema::enableForeignKeyConstraints();

        $allSnapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]);
        $this->assertCount(1, $allSnapshot['laporanList']);

        $filteredSnapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kecamatan_id' => $this->kecCoblong->id,
        ]);
        $this->assertCount(0, $filteredSnapshot['laporanList']);
    }

    /**
     * TC38-32: Berkas sementara disimpan di direktori privat dan selalu dibersihkan setelah selesai atau gagal.
     */
    public function test_private_temp_files_are_cleaned_up_on_success_and_failure(): void
    {
        $tempDir = $this->exportService->getPrivateTempDirectory();
        $this->assertStringContainsString('storage/app/private', str_replace('\\', '/', $tempDir));

        // Bersihkan jika ada sisa sebelumnya
        if (is_dir($tempDir)) {
            foreach (glob($tempDir.'/*') ?: [] as $f) {
                @unlink($f);
            }
        }

        $snapshot = $this->rekapService->getExportSnapshot([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]);

        // Sukses PDF & XLSX -> tidak ada file sisa
        $this->exportService->generateDocument($snapshot, 'pdf');
        $this->exportService->generateDocument($snapshot, 'xlsx');
        $this->assertCount(0, glob($tempDir.'/*') ?: []);

        // Simulasikan kegagalan generator -> exception dilempar dan tidak ada file sisa
        $failingExporter = new class($this->rekapService) extends RekapExportService
        {
            protected function renderPdfBytes(array $snapshot): string
            {
                throw new RuntimeException('Simulated DomPDF failure');
            }
        };

        try {
            $failingExporter->generateDocument($snapshot, 'pdf');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated DomPDF failure', $e->getMessage());
        }

        $this->assertCount(0, glob($tempDir.'/*') ?: []);
    }
}

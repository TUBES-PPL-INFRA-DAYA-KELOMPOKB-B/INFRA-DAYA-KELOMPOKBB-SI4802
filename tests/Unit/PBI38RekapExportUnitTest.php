<?php

namespace Tests\Unit;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PBI38RekapExportUnitTest extends TestCase
{
    use RefreshDatabase;

    protected RekapService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RekapService;
    }

    public function test_export_filename_uses_wib_timestamp_and_format_extension(): void
    {
        // 2026-10-31 18:05:09 UTC = 2026-11-01 01:05:09 WIB
        $utc = CarbonImmutable::create(2026, 10, 31, 18, 5, 9, 'UTC');

        $this->assertSame('rekap-laporan-periodik-20261101-010509.pdf', $this->service->buildExportFilename('pdf', $utc));
        $this->assertSame('rekap-laporan-periodik-20261101-010509.xlsx', $this->service->buildExportFilename('xlsx', $utc));
    }

    public function test_status_label_mapping_matches_standard_indonesian_labels(): void
    {
        $this->assertSame('Menunggu Verifikasi', $this->service->mapStatusLabel('menunggu_verifikasi'));
        $this->assertSame('Diproses', $this->service->mapStatusLabel('diproses'));
        $this->assertSame('Selesai', $this->service->mapStatusLabel('selesai'));
        $this->assertSame('Ditolak', $this->service->mapStatusLabel('ditolak'));
        $this->assertSame('-', $this->service->mapStatusLabel(null));
    }

    public function test_validate_export_parameters_accepts_valid_inputs_and_optional_semua(): void
    {
        $kategori = KategoriInfrastruktur::factory()->create();
        $kecamatan = Kecamatan::factory()->create();

        $allFilter = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => '',
            'kecamatan_id' => null,
            'format' => 'pdf',
        ]);
        $this->assertTrue($allFilter['valid']);
        $this->assertNull($allFilter['params']['kategori_id']);
        $this->assertNull($allFilter['params']['kecamatan_id']);
        $this->assertSame('pdf', $allFilter['params']['format']);

        $specificFilter = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => (string) $kategori->id,
            'kecamatan_id' => (string) $kecamatan->id,
            'format' => 'xlsx',
        ]);
        $this->assertTrue($specificFilter['valid']);
        $this->assertSame($kategori->id, $specificFilter['params']['kategori_id']);
        $this->assertSame($kecamatan->id, $specificFilter['params']['kecamatan_id']);
        $this->assertSame('xlsx', $specificFilter['params']['format']);
    }

    public function test_validate_export_parameters_rejects_invalid_dates_missing_ids_and_unsupported_formats(): void
    {
        $badDate = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-31',
            'tanggal_akhir' => '2026-10-01',
            'kategori_id' => null,
            'kecamatan_id' => null,
            'format' => 'pdf',
        ]);
        $this->assertFalse($badDate['valid']);
        $this->assertArrayHasKey('tanggal_mulai', $badDate['errors']);

        $badIds = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => '999999',
            'kecamatan_id' => 'abc',
            'format' => 'pdf',
        ]);
        $this->assertFalse($badIds['valid']);
        $this->assertArrayHasKey('kategori_id', $badIds['errors']);
        $this->assertArrayHasKey('kecamatan_id', $badIds['errors']);

        $emptyFormat = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => null,
            'kecamatan_id' => null,
            'format' => '',
        ]);
        $this->assertFalse($emptyFormat['valid']);
        $this->assertArrayHasKey('format', $emptyFormat['errors']);

        $csvFormat = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => null,
            'kecamatan_id' => null,
            'format' => 'csv',
        ]);
        $this->assertFalse($csvFormat['valid']);
        $this->assertArrayHasKey('format', $csvFormat['errors']);

        $exeFormat = $this->service->validateExportParameters([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => null,
            'kecamatan_id' => null,
            'format' => 'exe',
        ]);
        $this->assertFalse($exeFormat['valid']);
        $this->assertArrayHasKey('format', $exeFormat['errors']);
    }
}

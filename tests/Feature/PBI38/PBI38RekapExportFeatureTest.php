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
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PBI38RekapExportFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pimpinan;

    protected User $warga;

    protected User $petugas;

    protected Kecamatan $kecCoblong;

    protected Kecamatan $kecCicendo;

    protected Kelurahan $kelDago;

    protected Kelurahan $kelPasirkaliki;

    protected KategoriInfrastruktur $katJalan;

    protected KategoriInfrastruktur $katDrainase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pimpinan = User::factory()->create(['role' => 'pimpinan', 'is_active' => true]);
        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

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
     * TC38-03, TC38-04, TC38-05, TC38-18: Admin & Pimpinan mengunduh PDF & XLSX dengan ekstensi dan header sesuai.
     */
    public function test_tc38_03_04_05_18_admin_and_pimpinan_can_export_pdf_and_xlsx(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 10, 8, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        for ($i = 1; $i <= 25; $i++) {
            $this->createLaporan([
                'nomor_tiket' => sprintf('INFRA-EXP-%02d', $i),
                'status' => $i <= 10 ? 'selesai' : 'diproses',
                'created_at' => $ts->addMinutes($i),
            ]);
        }

        // Admin ekspor PDF
        $pdfResp = $this->actingAs($this->admin)->get(route('admin.rekap.ekspor', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'format' => 'pdf',
        ]));
        $pdfResp->assertOk();
        $pdfResp->assertHeader('content-type', 'application/pdf');
        $pdfDisp = $pdfResp->headers->get('content-disposition') ?? '';
        $this->assertStringContainsString('attachment', $pdfDisp);
        $this->assertStringContainsString('rekap-laporan-periodik-', $pdfDisp);
        $this->assertStringContainsString('.pdf', $pdfDisp);
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // Pimpinan ekspor XLSX
        $xlsxResp = $this->actingAs($this->pimpinan)->get(route('pimpinan.rekap.ekspor', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'format' => 'xlsx',
        ]));
        $xlsxResp->assertOk();
        $xlsxResp->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $xlsxDisp = $xlsxResp->headers->get('content-disposition') ?? '';
        $this->assertStringContainsString('attachment', $xlsxDisp);
        $this->assertStringContainsString('rekap-laporan-periodik-', $xlsxDisp);
        $this->assertStringContainsString('.xlsx', $xlsxDisp);
        $this->assertStringStartsWith('PK', $xlsxResp->getContent());
    }

    /**
     * TC38-08, TC38-09, TC38-10: Parameter tanggal, ID kategori/kecamatan tidak tersedia, dan format invalid ditolak (422).
     */
    public function test_tc38_08_09_10_invalid_filters_and_formats_are_rejected_without_file(): void
    {
        // Tanggal kosong / invalid / terbalik
        $badDate = $this->actingAs($this->admin)->getJson(route('admin.rekap.ekspor', [
            'tanggal_mulai' => '2026-10-31',
            'tanggal_akhir' => '2026-10-01',
            'format' => 'pdf',
        ]));
        $badDate->assertStatus(422);
        $badDate->assertHeaderMissing('content-disposition');

        // ID kategori & kecamatan tidak tersedia (KX / CX)
        $badIds = $this->actingAs($this->admin)->getJson(route('admin.rekap.ekspor', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'kategori_id' => 999999,
            'kecamatan_id' => 888888,
            'format' => 'xlsx',
        ]));
        $badIds->assertStatus(422);
        $badIds->assertJsonValidationErrors(['kategori_id', 'kecamatan_id']);
        $badIds->assertHeaderMissing('content-disposition');

        // Format kosong, csv, exe
        foreach (['', 'csv', 'exe'] as $fmt) {
            $badFormat = $this->actingAs($this->admin)->getJson(route('admin.rekap.ekspor', [
                'tanggal_mulai' => '2026-10-01',
                'tanggal_akhir' => '2026-10-31',
                'format' => $fmt,
            ]));
            $badFormat->assertStatus(422);
            $badFormat->assertJsonValidationErrors(['format']);
            $badFormat->assertHeaderMissing('content-disposition');
        }
    }

    /**
     * TC38-22 & TC38-23: Warga, Petugas, dan Guest/sesi berakhir ditolak dan tidak menerima dokumen.
     */
    public function test_tc38_22_23_unauthorized_roles_and_guests_cannot_export(): void
    {
        $params = [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'format' => 'pdf',
        ];

        // Guest / sesi kedaluwarsa
        $this->get(route('admin.rekap.ekspor', $params))->assertRedirect(route('login'));
        $this->getJson(route('admin.rekap.ekspor', $params))->assertUnauthorized()->assertHeaderMissing('content-disposition');
        $this->getJson(route('pimpinan.rekap.ekspor', $params))->assertUnauthorized()->assertHeaderMissing('content-disposition');

        // Warga & Petugas
        foreach ([$this->warga, $this->petugas] as $user) {
            $this->actingAs($user)->getJson(route('admin.rekap.ekspor', $params))
                ->assertForbidden()
                ->assertHeaderMissing('content-disposition');
            $this->actingAs($user)->getJson(route('pimpinan.rekap.ekspor', $params))
                ->assertForbidden()
                ->assertHeaderMissing('content-disposition');
        }

        // Pimpinan ditolak di prefix /admin
        $this->actingAs($this->pimpinan)->getJson(route('admin.rekap.ekspor', $params))
            ->assertForbidden()
            ->assertHeaderMissing('content-disposition');
    }

    /**
     * TC38-24, TC38-25, TC38-26: Kegagalan query dan generator tidak mengirim berkas rusak; Coba Lagi berhasil.
     */
    public function test_tc38_24_25_26_query_and_generator_failures_prevent_corrupt_download_and_allow_retry(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $this->createLaporan(['nomor_tiket' => 'INFRA-RETRY-01', 'status' => 'selesai', 'created_at' => $ts]);

        $faultyExportService = new class(app(RekapService::class)) extends RekapExportService
        {
            public bool $shouldFail = true;

            public function generateDocument(array $snapshot, string $format): array
            {
                if ($this->shouldFail) {
                    throw new RuntimeException('Simulated PDF/Excel generator error');
                }

                return parent::generateDocument($snapshot, $format);
            }
        };
        $this->app->instance(RekapExportService::class, $faultyExportService);

        $params = [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'format' => 'pdf',
        ];

        $failResp = $this->actingAs($this->admin)->getJson(route('admin.rekap.ekspor', $params));
        $failResp->assertStatus(500);
        $failResp->assertHeaderMissing('content-disposition');
        $failResp->assertJsonStructure(['message']);

        // Pulihkan fault dan pilih Coba Lagi dengan parameter sama
        $faultyExportService->shouldFail = false;

        $retryResp = $this->actingAs($this->admin)->getJson(route('admin.rekap.ekspor', $params));
        $retryResp->assertOk();
        $retryResp->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $retryResp->getContent());
    }

    /**
     * TC38-27 & TC38-29: Ekspor membaca status terbaru saat ekspor dan tidak mengubah record atau timestamp sumber.
     */
    public function test_tc38_27_and_29_export_reads_latest_status_and_is_strictly_readonly(): void
    {
        $createdAt = CarbonImmutable::create(2026, 10, 12, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $updatedAt = CarbonImmutable::create(2026, 10, 12, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $laporan = $this->createLaporan([
            'nomor_tiket' => 'INFRA-LIVE-STATUS',
            'status' => 'diproses',
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        // Status berubah setelah halaman rekap dibuka
        $laporan->status = 'selesai';
        $laporan->timestamps = false;
        $laporan->save();

        $resp = $this->actingAs($this->admin)->get(route('admin.rekap.ekspor', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'format' => 'xlsx',
        ]));
        $resp->assertOk();

        // Verifikasi sumber tidak berubah akibat aksi ekspor (TC38-29)
        $fresh = $laporan->fresh();
        $this->assertSame('selesai', $fresh->status);
        $this->assertSame($createdAt->format('Y-m-d H:i:s'), $fresh->created_at->format('Y-m-d H:i:s'));
        $this->assertSame($updatedAt->format('Y-m-d H:i:s'), $fresh->updated_at->format('Y-m-d H:i:s'));
    }
}

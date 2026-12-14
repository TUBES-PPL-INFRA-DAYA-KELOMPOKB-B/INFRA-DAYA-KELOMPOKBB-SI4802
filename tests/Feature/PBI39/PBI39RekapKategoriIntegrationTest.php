<?php

namespace Tests\Feature\PBI39;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\RekapKategoriService;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PBI39RekapKategoriIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    protected RekapKategoriService $service;

    protected RekapService $rekapService;

    protected User $warga;

    protected Kelurahan $kelurahan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RekapKategoriService::class);
        $this->rekapService = app(RekapService::class);

        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kec = Kecamatan::factory()->create(['nama_kecamatan' => 'Coblong']);
        $this->kelurahan = Kelurahan::factory()->create([
            'kecamatan_id' => $kec->id,
            'nama_kelurahan' => 'Dago',
        ]);
    }

    protected function createLaporan(int $kategoriId, array $overrides = []): LaporanKerusakan
    {
        return LaporanKerusakan::factory()->create(array_merge([
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $kategoriId,
        ], $overrides));
    }

    /**
     * TC39-03, TC39-04, TC39-05, TC39-14: D20 (8, 6, 4, 2) + konsistensi tabel, grafik, & total PBI-37.
     */
    public function test_d20_aggregation_matches_pbi37_total_and_chart_equals_table(): void
    {
        $k1 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Drainase']);
        $k2 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $k3 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'PJU']);
        $k4 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Trotoar']);

        $ts = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        // K1: 8 laporan (4 selesai, 2 diproses, 1 menunggu, 1 ditolak)
        foreach (['selesai', 'selesai', 'selesai', 'selesai', 'diproses', 'diproses', 'menunggu_verifikasi', 'ditolak'] as $st) {
            $this->createLaporan($k1->id, ['status' => $st, 'created_at' => $ts]);
        }
        // K2: 6 laporan (3 selesai, 2 diproses, 1 menunggu)
        foreach (['selesai', 'selesai', 'selesai', 'diproses', 'diproses', 'menunggu_verifikasi'] as $st) {
            $this->createLaporan($k2->id, ['status' => $st, 'created_at' => $ts]);
        }
        // K3: 4 laporan (2 selesai, 1 diproses, 1 ditolak)
        foreach (['selesai', 'selesai', 'diproses', 'ditolak'] as $st) {
            $this->createLaporan($k3->id, ['status' => $st, 'created_at' => $ts]);
        }
        // K4: 2 laporan (1 selesai, 1 menunggu)
        foreach (['selesai', 'menunggu_verifikasi'] as $st) {
            $this->createLaporan($k4->id, ['status' => $st, 'created_at' => $ts]);
        }

        $pbi39 = $this->service->getCategorySummaryData('2026-10-01', '2026-10-31');
        $pbi37 = $this->rekapService->getRekapData(['tanggal_mulai' => '2026-10-01', 'tanggal_akhir' => '2026-10-31'], 1, 20);

        // Cocokkan persis dengan PBI-37
        $this->assertSame($pbi37['stats']['total'], $pbi39['overall']['total_laporan']);
        $this->assertSame($pbi37['stats']['selesai'], $pbi39['overall']['selesai']);
        $this->assertSame($pbi37['stats']['diproses'], $pbi39['overall']['diproses']);
        $this->assertSame($pbi37['stats']['menunggu'], $pbi39['overall']['menunggu_verifikasi']);
        $this->assertSame($pbi37['stats']['ditolak'], $pbi39['overall']['ditolak']);
        $this->assertSame(20, $pbi39['overall']['total_laporan']);
        $this->assertSame('50%', $pbi39['overall']['persentase_penyelesaian_label']);

        // Tabel & grafik memiliki urutan dan nilai identik
        $this->assertSame(
            array_column($pbi39['rows'], 'total_laporan'),
            array_column($pbi39['chart'], 'total_laporan')
        );
        $this->assertSame([8, 6, 4, 2], array_column($pbi39['rows'], 'total_laporan'));
    }

    /**
     * TC39-06: Kategori A (1/1 selesai) dan Kategori B (0/9 selesai) -> keseluruhan 10%.
     */
    public function test_tc39_06_weighted_overall_completion_is_10_percent(): void
    {
        $katA = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Kategori A']);
        $katB = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Kategori B']);
        $ts = CarbonImmutable::create(2026, 10, 10, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $this->createLaporan($katA->id, ['status' => 'selesai', 'created_at' => $ts]);
        for ($i = 1; $i <= 9; $i++) {
            $this->createLaporan($katB->id, ['status' => 'diproses', 'created_at' => $ts]);
        }

        $data = $this->service->getCategorySummaryData('2026-10-01', '2026-10-31');

        $this->assertSame(10, $data['overall']['total_laporan']);
        $this->assertSame(1, $data['overall']['selesai']);
        $this->assertSame(10.0, $data['overall']['persentase_penyelesaian']);
        $this->assertSame('10%', $data['overall']['persentase_penyelesaian_label']);
        $this->assertSame('100%', $data['rows'][0]['persentase_penyelesaian_label']);
        $this->assertSame('0%', $data['rows'][1]['persentase_penyelesaian_label']);
    }

    /**
     * TC39-15 & TC39-16: Urutan alfabetis berbeda dari ID, serta dua ID kategori dengan nama sama tetap terpisah.
     */
    public function test_tc39_15_and_16_alphabetical_sorting_and_duplicate_names_separated_by_id(): void
    {
        $id1 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Zebra Drainase']);
        $id2 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $id3 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'jalan rusak']);
        $ts = CarbonImmutable::create(2026, 10, 10, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $this->createLaporan($id1->id, ['created_at' => $ts]);
        $this->createLaporan($id2->id, ['created_at' => $ts]);
        $this->createLaporan($id3->id, ['created_at' => $ts]);
        $this->createLaporan($id3->id, ['created_at' => $ts]);

        $data = $this->service->getCategorySummaryData('2026-10-01', '2026-10-31');

        // Urutan harus: Jalan Rusak (id2), Jalan Rusak (id3), Zebra Drainase (id1)
        $this->assertSame([$id2->id, $id3->id, $id1->id], array_column($data['rows'], 'kategori_id'));
        $this->assertSame([1, 2, 1], array_column($data['rows'], 'total_laporan'));
    }

    /**
     * TC39-24, TC39-25, TC39-26, TC39-27:
     * Referensi hilang masuk kelompok "Kategori tidak tersedia" & cocok dengan PBI-37, perubahan status/kategori & batas UTC->WIB.
     */
    public function test_tc39_24_25_26_27_missing_category_utc_boundaries_and_live_updates(): void
    {
        config(['app.timezone' => 'UTC']);

        $k1 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Drainase']);
        $k2 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan']);

        // Tepat batas WIB (1 Okt 00:00 WIB & 31 Okt 23:59:59 WIB masuk; 1 Nov 00:00 WIB keluar)
        $inStart = $this->createLaporan($k1->id, [
            'status' => 'diproses',
            'created_at' => CarbonImmutable::create(2026, 9, 30, 17, 0, 0, 'UTC'),
        ]);
        $this->createLaporan($k1->id, [
            'status' => 'selesai',
            'created_at' => CarbonImmutable::create(2026, 10, 31, 16, 59, 59, 'UTC'),
        ]);
        $this->createLaporan($k1->id, [
            'status' => 'selesai',
            'created_at' => CarbonImmutable::create(2026, 10, 31, 17, 0, 0, 'UTC'), // 1 Nov 00:00 WIB -> keluar
        ]);

        // Laporan dengan kategori hilang (DU)
        $orphan = $this->createLaporan($k1->id, [
            'nomor_tiket' => 'INFRA-DU-001',
            'status' => 'menunggu_verifikasi',
            'created_at' => CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'UTC'),
        ]);

        Schema::disableForeignKeyConstraints();
        DB::table('laporan_kerusakan')->where('id', $orphan->id)->update(['kategori_id' => 999999]);
        Schema::enableForeignKeyConstraints();

        $summary = $this->service->getCategorySummaryData('2026-10-01', '2026-10-31', 'UTC');
        $pbi37 = $this->rekapService->getRekapData(['tanggal_mulai' => '2026-10-01', 'tanggal_akhir' => '2026-10-31'], 1, 20, 'UTC');

        $this->assertSame($pbi37['stats']['total'], $summary['overall']['total_laporan']);
        $this->assertSame(3, $summary['overall']['total_laporan']);

        $missingGroup = collect($summary['rows'])->firstWhere('is_missing_group', true);
        $this->assertNotNull($missingGroup);
        $this->assertSame('Kategori tidak tersedia', $missingGroup['nama_kategori']);
        $this->assertSame('tidak-tersedia', $missingGroup['route_param']);
        $this->assertSame(1, $missingGroup['total_laporan']);

        // Ubah status $inStart menjadi selesai dan pindah kategori k1 -> k2 (TC39-25, TC39-26)
        $inStart->update(['status' => 'selesai', 'kategori_id' => $k2->id]);
        $reloaded = $this->service->getCategorySummaryData('2026-10-01', '2026-10-31', 'UTC');

        $k1Row = collect($reloaded['rows'])->firstWhere('kategori_id', $k1->id);
        $k2Row = collect($reloaded['rows'])->firstWhere('kategori_id', $k2->id);
        $this->assertSame(1, $k1Row['total_laporan']);
        $this->assertSame(1, $k2Row['total_laporan']);
        $this->assertSame(1, $k2Row['selesai']);
        $this->assertSame(3, $reloaded['overall']['total_laporan']);
    }
}

<?php

namespace Tests\Feature\PBI37;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PBI37RekapIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected RekapService $service;

    protected User $warga;

    protected Kecamatan $kecamatan;

    protected Kelurahan $kelurahan;

    protected KategoriInfrastruktur $kategori;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RekapService::class);

        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->kecamatan = Kecamatan::factory()->create(['nama_kecamatan' => 'Coblong']);
        $this->kelurahan = Kelurahan::factory()->create([
            'kecamatan_id' => $this->kecamatan->id,
            'nama_kelurahan' => 'Dago',
        ]);
        $this->kategori = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
    }

    protected function createLaporan(array $overrides = []): LaporanKerusakan
    {
        return LaporanKerusakan::factory()->create(array_merge([
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
        ], $overrides));
    }

    public function test_wib_boundaries_with_utc_storage_include_l1_l2_and_exclude_l3_l4(): void
    {
        config(['app.timezone' => 'UTC']);

        // L1: 1 Oktober 2026 00:00:00 WIB = 2026-09-30 17:00:00 UTC (MASUK)
        $l1 = $this->createLaporan([
            'nomor_tiket' => 'INFRA-L1-BOUND',
            'created_at' => CarbonImmutable::create(2026, 10, 1, 0, 0, 0, 'Asia/Jakarta')->utc(),
            'updated_at' => CarbonImmutable::create(2026, 10, 1, 0, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        // L2: 31 Oktober 2026 23:59:59 WIB = 2026-10-31 16:59:59 UTC (MASUK)
        $l2 = $this->createLaporan([
            'nomor_tiket' => 'INFRA-L2-BOUND',
            'created_at' => CarbonImmutable::create(2026, 10, 31, 23, 59, 59, 'Asia/Jakarta')->utc(),
            'updated_at' => CarbonImmutable::create(2026, 10, 31, 23, 59, 59, 'Asia/Jakarta')->utc(),
        ]);

        // L3: 30 September 2026 23:59:59 WIB = 2026-09-30 16:59:59 UTC (KELUAR)
        $this->createLaporan([
            'nomor_tiket' => 'INFRA-L3-OUT',
            'created_at' => CarbonImmutable::create(2026, 9, 30, 23, 59, 59, 'Asia/Jakarta')->utc(),
            'updated_at' => CarbonImmutable::create(2026, 9, 30, 23, 59, 59, 'Asia/Jakarta')->utc(),
        ]);

        // L4: 1 November 2026 00:00:00 WIB = 2026-10-31 17:00:00 UTC (KELUAR)
        $this->createLaporan([
            'nomor_tiket' => 'INFRA-L4-OUT',
            'created_at' => CarbonImmutable::create(2026, 11, 1, 0, 0, 0, 'Asia/Jakarta')->utc(),
            'updated_at' => CarbonImmutable::create(2026, 11, 1, 0, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $data = $this->service->getRekapData([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ], 1, 20, 'UTC');

        $this->assertSame(2, $data['stats']['total']);
        $tickets = $data['laporanList']->pluck('nomor_tiket')->all();
        $this->assertSame([$l2->nomor_tiket, $l1->nomor_tiket], $tickets);
    }

    public function test_selection_uses_created_at_not_updated_at(): void
    {
        config(['app.timezone' => 'UTC']);

        // Dibuat Oktober, diperbarui November -> tetap masuk rekap Oktober (TC37-18)
        $inOktober = $this->createLaporan([
            'nomor_tiket' => 'INFRA-OCT-CREATED',
            'status' => 'selesai',
            'created_at' => CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->utc(),
            'updated_at' => CarbonImmutable::create(2026, 11, 5, 10, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Dibuat September, diperbarui Oktober -> tidak masuk rekap Oktober (TC37-19)
        $this->createLaporan([
            'nomor_tiket' => 'INFRA-SEP-UPDATED-OCT',
            'status' => 'selesai',
            'created_at' => CarbonImmutable::create(2026, 9, 25, 10, 0, 0, 'Asia/Jakarta')->utc(),
            'updated_at' => CarbonImmutable::create(2026, 10, 5, 10, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $data = $this->service->getRekapData([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ], 1, 20, 'UTC');

        $this->assertSame(1, $data['stats']['total']);
        $this->assertSame([$inOktober->nomor_tiket], $data['laporanList']->pluck('nomor_tiket')->all());
    }

    public function test_status_aggregation_counts_each_report_once_and_reflects_updates(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 10, 12, 0, 0, config('app.timezone'));

        foreach (range(1, 2) as $i) {
            $this->createLaporan(['status' => 'menunggu_verifikasi', 'created_at' => $ts]);
        }
        $diprosesList = [];
        foreach (range(1, 3) as $i) {
            $diprosesList[] = $this->createLaporan(['status' => 'diproses', 'created_at' => $ts]);
        }
        foreach (range(1, 4) as $i) {
            $this->createLaporan(['status' => 'selesai', 'created_at' => $ts]);
        }
        $this->createLaporan(['status' => 'ditolak', 'created_at' => $ts]);

        $filters = ['tanggal_mulai' => '2026-10-01', 'tanggal_akhir' => '2026-10-31'];
        $data = $this->service->getRekapData($filters, 1, 20);

        $this->assertSame(10, $data['stats']['total']);
        $this->assertSame(2, $data['stats']['menunggu']);
        $this->assertSame(3, $data['stats']['diproses']);
        $this->assertSame(4, $data['stats']['selesai']);
        $this->assertSame(1, $data['stats']['ditolak']);
        $this->assertSame(40.0, $data['stats']['persentase_penyelesaian']);
        $this->assertSame('40%', $data['stats']['persentase_label']);

        // Ubah satu laporan diproses menjadi selesai (TC37-20)
        $diprosesList[0]->update(['status' => 'selesai']);
        $reloaded = $this->service->getRekapData($filters, 1, 20);

        $this->assertSame(10, $reloaded['stats']['total']);
        $this->assertSame(2, $reloaded['stats']['diproses']);
        $this->assertSame(5, $reloaded['stats']['selesai']);
        $this->assertSame('50%', $reloaded['stats']['persentase_label']);
    }

    public function test_ordering_uses_created_at_desc_then_id_desc_and_pagination_is_consistent(): void
    {
        $sameTime = CarbonImmutable::create(2026, 10, 12, 14, 0, 0, config('app.timezone'));

        $first = $this->createLaporan(['nomor_tiket' => 'INFRA-SAME-1', 'created_at' => $sameTime]);
        $second = $this->createLaporan(['nomor_tiket' => 'INFRA-SAME-2', 'created_at' => $sameTime]);

        $data = $this->service->getRekapData([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ], 1, 20);

        $ids = $data['laporanList']->pluck('id')->all();
        $this->assertSame([$second->id, $first->id], $ids);
    }

    public function test_pagination_25_reports_splits_20_and_5_while_summary_remains_25(): void
    {
        $base = CarbonImmutable::create(2026, 10, 15, 9, 0, 0, config('app.timezone'));
        foreach (range(1, 25) as $i) {
            $this->createLaporan([
                'status' => $i <= 10 ? 'selesai' : 'diproses',
                'created_at' => $base->addMinutes($i),
            ]);
        }

        $filters = ['tanggal_mulai' => '2026-10-01', 'tanggal_akhir' => '2026-10-31'];

        $page1 = $this->service->getRekapData($filters, 1, 20);
        $this->assertCount(20, $page1['laporanList']->items());
        $this->assertSame(25, $page1['stats']['total']);
        $this->assertSame(10, $page1['stats']['selesai']);
        $this->assertSame(15, $page1['stats']['diproses']);

        $page2 = $this->service->getRekapData($filters, 2, 20);
        $this->assertCount(5, $page2['laporanList']->items());
        $this->assertSame(25, $page2['stats']['total']);
        $this->assertSame(10, $page2['stats']['selesai']);
        $this->assertSame(15, $page2['stats']['diproses']);
    }
}

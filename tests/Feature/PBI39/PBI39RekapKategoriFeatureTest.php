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
use RuntimeException;
use Tests\TestCase;

class PBI39RekapKategoriFeatureTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected User $pimpinan;

    protected User $warga;

    protected User $petugas;

    protected Kelurahan $kelurahan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pimpinan = User::factory()->create(['role' => 'pimpinan', 'is_active' => true]);
        $this->warga = User::factory()->create([
            'role' => 'warga',
            'email' => 'rahasia.pbi39@example.test',
            'phone' => '081277776666',
            'is_active' => true,
        ]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

        $kec = Kecamatan::factory()->create(['nama_kecamatan' => 'Coblong']);
        $this->kelurahan = Kelurahan::factory()->create([
            'kecamatan_id' => $kec->id,
            'nama_kelurahan' => 'Dago',
        ]);
    }

    protected function tearDown(): void
    {
        try {
            CarbonImmutable::setTestNow();
            \Illuminate\Support\Carbon::setTestNow();
        } finally {
            parent::tearDown();
        }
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
     * TC39-01 & TC39-02: Admin & Pimpinan membuka rekapitulasi dengan periode awal WIB, tabel & grafik tampil, detail baca-saja.
     */
    public function test_tc39_01_02_admin_and_pimpinan_open_summary_and_detail(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 11, 2, 13, 0, 0, 'Asia/Jakarta'));

        $kat = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $lap = $this->createLaporan($kat->id, [
            'nomor_tiket' => 'INFRA-39-NOV1',
            'status' => 'selesai',
            'created_at' => CarbonImmutable::create(2026, 11, 1, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        $adminIdx = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index'));
        $adminIdx->assertOk();
        $adminIdx->assertViewHas('activePeriod', ['tanggal_mulai' => '2026-11-01', 'tanggal_akhir' => '2026-11-02']);
        $adminIdx->assertSee('Periode Aktif: 1–2 November 2026 (WIB)');
        $adminIdx->assertSee('created_at');
        $adminIdx->assertSee('Menggunakan status terbaru laporan');
        $adminIdx->assertSee('Grafik Jumlah Laporan per Kategori');
        $adminIdx->assertSee('Jalan Rusak');

        $pimpDetail = $this->actingAs($this->pimpinan)->get(route('pimpinan.rekap-kategori.show', ['kategori' => $kat->id]));
        $pimpDetail->assertOk();
        $pimpDetail->assertSee('Mode Baca-Saja');
        $pimpDetail->assertSee($lap->nomor_tiket);
        $pimpDetail->assertSee('Kembali ke Rekapitulasi');
    }

    /**
     * TC39-07, TC39-08, TC39-09: K0 tetap muncul (0%, —, rincian kosong), periode D0 ("—"), tanpa master ("Data kategori belum tersedia").
     */
    public function test_tc39_07_08_09_empty_category_empty_period_and_no_master_states(): void
    {
        // TC39-09: tidak ada master kategori dan tidak ada laporan
        $noMaster = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index'));
        $noMaster->assertOk();
        $noMaster->assertSee('Data kategori belum tersedia');

        // Buat K1 ada laporan dan K0 tanpa laporan
        $k1 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Drainase']);
        $k0 = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jembatan']);
        $ts = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $this->createLaporan($k1->id, ['status' => 'selesai', 'created_at' => $ts]);

        // TC39-07: K0 memiliki distribusi 0% dan penyelesaian "—", rinciannya kosong dengan pesan sesuai PRD
        $idxWithK0 = $this->actingAs($this->admin)->getJson(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $idxWithK0->assertOk();
        $k0Row = collect($idxWithK0->json('kategori'))->firstWhere('kategori_id', $k0->id);
        $this->assertSame(0, $k0Row['total_laporan']);
        $this->assertSame('0%', $k0Row['persentase_distribusi_label']);
        $this->assertSame('—', $k0Row['persentase_penyelesaian_label']);

        $k0Detail = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', [
            'kategori' => $k0->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $k0Detail->assertOk();
        $k0Detail->assertSee('Tidak ada laporan pada kategori ini dalam periode yang dipilih');

        // TC39-08: Periode tanpa laporan (D0) -> seluruh persentase "—" & pesan periode tanpa laporan
        $emptyPeriod = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-31',
        ]));
        $emptyPeriod->assertOk();
        $emptyPeriod->assertSee('Tidak ada laporan pada periode ini');
        $emptyPeriod->assertSee('Grafik menampilkan keadaan tanpa data');
    }

    /**
     * TC39-11, TC39-12, TC39-13: Periode satu hari diterima; tanggal kosong, invalid, atau terbalik ditolak (422).
     */
    public function test_tc39_11_12_13_single_day_and_invalid_dates(): void
    {
        $kat = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan']);
        $this->createLaporan($kat->id, [
            'created_at' => CarbonImmutable::create(2026, 10, 15, 12, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        // Satu hari
        $single = $this->actingAs($this->admin)->getJson(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-15',
            'tanggal_akhir' => '2026-10-15',
        ]));
        $single->assertOk();
        $single->assertJsonPath('ringkasan_keseluruhan.total_laporan', 1);

        // Kosong / kalender invalid / terbalik -> 422
        $this->actingAs($this->admin)->getJson(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '',
            'tanggal_akhir' => '2026-10-31',
        ]))->assertStatus(422)->assertJsonMissingPath('kategori');

        $this->actingAs($this->admin)->getJson(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => 'abc',
            'tanggal_akhir' => '2026-02-30',
        ]))->assertStatus(422);

        $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-31',
            'tanggal_akhir' => '2026-10-01',
        ]))->assertStatus(422)->assertSee('Tanggal mulai tidak boleh melebihi tanggal akhir.');
    }

    /**
     * TC39-17, TC39-18, TC39-19, TC39-20, TC39-21, TC39-24, TC39-33:
     * Rincian kategori (D25: 20 + 5), kembali ke rekapitulasi mempertahankan periode, Reset, KX ditolak (404), penanda khusus, page 99/0/teks.
     */
    public function test_tc39_17_to_21_24_and_33_detail_pagination_marker_and_invalid_params(): void
    {
        $kat = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $otherKat = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'PJU']);

        $base = CarbonImmutable::create(2026, 10, 10, 8, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        for ($i = 1; $i <= 25; $i++) {
            $this->createLaporan($kat->id, [
                'nomor_tiket' => sprintf('INFRA-K1-%02d', $i),
                'status' => $i <= 5 ? 'selesai' : 'diproses',
                'created_at' => $base->addMinutes($i),
            ]);
        }
        // Laporan kategori lain & luar periode
        $this->createLaporan($otherKat->id, ['nomor_tiket' => 'INFRA-OTHER', 'created_at' => $base]);
        $this->createLaporan($kat->id, [
            'nomor_tiket' => 'INFRA-OUT-PERIOD',
            'created_at' => CarbonImmutable::create(2026, 9, 25, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        // Page 1 -> 20 baris, total kategori 25
        $p1 = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', [
            'kategori' => $kat->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 1,
        ]));
        $p1->assertOk();
        $p1->assertViewHas('laporanList', fn ($pg) => count($pg->items()) === 20 && $pg->total() === 25);
        $p1->assertViewHas('backToSummaryUrl', route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));

        // Page 2 -> 5 baris, ringkasan tetap 25
        $p2 = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', [
            'kategori' => $kat->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 2,
        ]));
        $p2->assertOk();
        $p2->assertViewHas('laporanList', fn ($pg) => count($pg->items()) === 5 && $pg->total() === 25);
        $p2->assertViewHas('stats', fn ($s) => $s['total_laporan'] === 25 && $s['selesai'] === 5);

        // Page 99 -> redirect ke page 2 (TC39-33)
        $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', [
            'kategori' => $kat->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 99,
        ]))->assertRedirect(route('admin.rekap-kategori.show', [
            'kategori' => $kat->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 2,
        ]));

        // Page 0 dan teks ditolak (422) (TC39-33)
        $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', [
            'kategori' => $kat->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 0,
        ]))->assertStatus(422);

        $this->actingAs($this->admin)->getJson(route('admin.rekap-kategori.show', [
            'kategori' => $kat->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 'abc',
        ]))->assertStatus(422)->assertJsonValidationErrors(['page']);

        // Kategori ID fiktif (KX) ditolak 404 tanpa tampilkan kategori lain (TC39-21)
        $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', ['kategori' => 999999]))
            ->assertNotFound()
            ->assertSee('Kategori Tidak Ditemukan');

        // Kelompok penanda khusus tidak-tersedia (TC39-24)
        $orphan = $this->createLaporan($kat->id, ['nomor_tiket' => 'INFRA-ORPHAN-SHOW', 'created_at' => $base]);
        Schema::disableForeignKeyConstraints();
        DB::table('laporan_kerusakan')->where('id', $orphan->id)->update(['kategori_id' => 999999]);
        Schema::enableForeignKeyConstraints();

        $missingDetail = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.show', [
            'kategori' => RekapKategoriService::MISSING_CATEGORY_MARKER,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $missingDetail->assertOk();
        $missingDetail->assertSee('Kategori tidak tersedia');
        $missingDetail->assertSee('INFRA-ORPHAN-SHOW');

        // Reset mengembalikan periode awal WIB (TC39-20)
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 11, 2, 12, 0, 0, 'Asia/Jakarta'));
        $reset = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index'));
        $reset->assertOk();
        $reset->assertViewHas('activePeriod', ['tanggal_mulai' => '2026-11-01', 'tanggal_akhir' => '2026-11-02']);
    }

    /**
     * TC39-22 & TC39-23: Warga, Petugas, dan Guest ditolak pada seluruh endpoint tabel, grafik, dan rincian.
     */
    public function test_tc39_22_23_unauthorized_roles_and_guests_blocked(): void
    {
        $kat = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Drainase']);

        $this->get(route('admin.rekap-kategori.index'))->assertRedirect(route('login'));
        $this->get(route('admin.rekap-kategori.show', $kat->id))->assertRedirect(route('login'));
        $this->getJson(route('admin.rekap-kategori.index'))->assertUnauthorized();
        $this->getJson(route('pimpinan.rekap-kategori.show', $kat->id))->assertUnauthorized();

        foreach ([$this->warga, $this->petugas] as $user) {
            $this->actingAs($user)->get(route('admin.rekap-kategori.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.rekap-kategori.show', $kat->id))->assertForbidden();
            $this->actingAs($user)->getJson(route('pimpinan.rekap-kategori.index'))->assertForbidden()->assertJsonMissingPath('kategori');
            $this->actingAs($user)->getJson(route('pimpinan.rekap-kategori.show', $kat->id))->assertForbidden()->assertJsonMissingPath('data');
        }

        $this->actingAs($this->pimpinan)->get(route('admin.rekap-kategori.index'))->assertForbidden();
    }

    /**
     * TC39-28 & TC39-29: Kegagalan query dibedakan dari hasil kosong (500 + Coba Lagi), pulih saat fault dihapus.
     */
    public function test_tc39_28_29_query_failure_shows_retry_and_recovers(): void
    {
        $kat = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Drainase']);
        $ts = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $this->createLaporan($kat->id, ['nomor_tiket' => 'INFRA-39-REC', 'created_at' => $ts]);

        $faulty = new class(app(RekapService::class)) extends RekapKategoriService
        {
            public bool $shouldFail = true;

            public function getCategorySummaryData(string $tanggalMulai, string $tanggalAkhir, ?string $storageTimezone = null): array
            {
                if ($this->shouldFail) {
                    throw new RuntimeException('Simulated aggregation failure');
                }

                return parent::getCategorySummaryData($tanggalMulai, $tanggalAkhir, $storageTimezone);
            }
        };
        $this->app->instance(RekapKategoriService::class, $faulty);

        $failResp = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $failResp->assertStatus(500);
        $failResp->assertSee('Gagal Memuat Rekapitulasi per Kategori');
        $failResp->assertSee('Coba Lagi');
        $failResp->assertDontSee('Tidak ada laporan pada periode ini');

        $faulty->shouldFail = false;
        $okResp = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $okResp->assertOk();
        $okResp->assertSee('Drainase');
    }

    /**
     * TC39-30, TC39-31, TC39-34: Baca-saja tanpa ubah sumber, tanpa kredensial/PII, dan XSS kategori aman.
     */
    public function test_tc39_30_31_34_readonly_no_pii_and_xss_escaped_category_name(): void
    {
        $katXss = KategoriInfrastruktur::factory()->create(['nama_kategori' => '<script>alert("xss")</script> Drainase']);
        $createdAt = CarbonImmutable::create(2026, 10, 12, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $updatedAt = CarbonImmutable::create(2026, 10, 12, 11, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $lap = $this->createLaporan($katXss->id, [
            'nomor_tiket' => 'INFRA-39-RO',
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        $htmlResp = $this->actingAs($this->admin)->get(route('admin.rekap-kategori.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $htmlResp->assertOk();
        $htmlResp->assertDontSee('<script>alert("xss")</script>', false);
        $htmlResp->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
        $htmlResp->assertDontSee('rahasia.pbi39@example.test');
        $htmlResp->assertDontSee('081277776666');

        $jsonResp = $this->actingAs($this->admin)->getJson(route('admin.rekap-kategori.show', [
            'kategori' => $katXss->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $jsonResp->assertOk();
        $content = $jsonResp->getContent();
        $this->assertStringNotContainsString('password', $content);
        $this->assertStringNotContainsString('rahasia.pbi39@example.test', $content);
        $this->assertStringNotContainsString('081277776666', $content);

        // Record & timestamp sumber tidak berubah
        $fresh = $lap->fresh();
        $this->assertSame($createdAt->format('Y-m-d H:i:s'), $fresh->created_at->format('Y-m-d H:i:s'));
        $this->assertSame($updatedAt->format('Y-m-d H:i:s'), $fresh->updated_at->format('Y-m-d H:i:s'));
    }
}

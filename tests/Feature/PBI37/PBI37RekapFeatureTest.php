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
use RuntimeException;
use Tests\TestCase;

class PBI37RekapFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pimpinan;

    protected User $warga;

    protected User $petugas;

    protected Kecamatan $kecamatan;

    protected Kelurahan $kelurahan;

    protected KategoriInfrastruktur $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pimpinan = User::factory()->create(['role' => 'pimpinan', 'is_active' => true]);
        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

        $this->kecamatan = Kecamatan::factory()->create(['nama_kecamatan' => 'Coblong']);
        $this->kelurahan = Kelurahan::factory()->create([
            'kecamatan_id' => $this->kecamatan->id,
            'nama_kelurahan' => 'Dago',
        ]);
        $this->kategori = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);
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

    protected function createLaporan(array $overrides = []): LaporanKerusakan
    {
        return LaporanKerusakan::factory()->create(array_merge([
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
        ], $overrides));
    }

    /**
     * TC37-01 & TC37-29: Periode awal 1 bulan berjalan s.d. hari ini (WIB), metadata terlihat jelas.
     */
    public function test_tc37_01_and_29_admin_opens_rekap_with_default_wib_period_and_metadata(): void
    {
        $frozenWib = CarbonImmutable::create(2026, 11, 2, 14, 30, 0, 'Asia/Jakarta');
        CarbonImmutable::setTestNow($frozenWib);

        $inPeriod = $this->createLaporan([
            'nomor_tiket' => 'INFRA-NOV-0001',
            'judul' => 'Jalan Amblas November',
            'status' => 'selesai',
            'created_at' => CarbonImmutable::create(2026, 11, 1, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        $outOfPeriod = $this->createLaporan([
            'nomor_tiket' => 'INFRA-OCT-0001',
            'judul' => 'Laporan Oktober Lama',
            'status' => 'diproses',
            'created_at' => CarbonImmutable::create(2026, 10, 31, 23, 59, 59, 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rekap.index'));

        $response->assertOk();
        $response->assertViewHas('activePeriod', [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-02',
        ]);
        $response->assertSee('Periode Aktif: 1–2 November 2026 (WIB)');
        $response->assertSee('created_at');
        $response->assertSee('Menggunakan status terbaru laporan');
        $response->assertSee('WIB');
        $response->assertViewHas('laporanList', function ($paginator) use ($inPeriod, $outOfPeriod) {
            $ids = $paginator->pluck('id')->all();

            return in_array($inPeriod->id, $ids, true) && ! in_array($outOfPeriod->id, $ids, true);
        });
    }

    /**
     * TC37-02: Pimpinan dapat mengakses halaman rekap dan detail baca-saja.
     */
    public function test_tc37_02_pimpinan_can_access_rekap_and_readonly_detail(): void
    {
        $laporan = $this->createLaporan([
            'nomor_tiket' => 'INFRA-PIMP-001',
            'judul' => 'Drainase Tersumbat Dago',
            'status' => 'diproses',
        ]);

        $indexResp = $this->actingAs($this->pimpinan)->get(route('pimpinan.rekap.index'));
        $indexResp->assertOk();
        $indexResp->assertSee('INFRA-PIMP-001');
        $indexResp->assertSee('Lihat Detail');

        $detailResp = $this->actingAs($this->pimpinan)->get(route('pimpinan.rekap.show', $laporan->id));
        $detailResp->assertOk();
        $detailResp->assertSee('Mode Baca-Saja');
        $detailResp->assertSee('INFRA-PIMP-001');
        $detailResp->assertSee('Drainase Tersumbat Dago');
        $detailResp->assertSee('Kembali ke Rekap');
        $detailResp->assertDontSee('Terima Aduan');
        $detailResp->assertDontSee('Tolak Aduan');
    }

    /**
     * TC37-03 & TC37-28: Perhitungan D10 (40%) dan pecahan berulang 1/3 (33,33%).
     */
    public function test_tc37_03_and_28_summary_counts_and_percentage_rounding(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        foreach (range(1, 2) as $i) {
            $this->createLaporan(['status' => 'menunggu_verifikasi', 'created_at' => $ts]);
        }
        foreach (range(1, 3) as $i) {
            $this->createLaporan(['status' => 'diproses', 'created_at' => $ts]);
        }
        foreach (range(1, 4) as $i) {
            $this->createLaporan(['status' => 'selesai', 'created_at' => $ts]);
        }
        $this->createLaporan(['status' => 'ditolak', 'created_at' => $ts]);

        $respD10 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $respD10->assertOk();
        $respD10->assertViewHas('stats', function ($stats) {
            return $stats['total'] === 10
                && $stats['menunggu'] === 2
                && $stats['diproses'] === 3
                && $stats['selesai'] === 4
                && $stats['ditolak'] === 1
                && $stats['persentase_label'] === '40%';
        });
        $respD10->assertSee('40%');

        // Uji pecahan berulang: 1 Selesai dari 3 laporan di November -> 33,33%
        $novTs = CarbonImmutable::create(2026, 11, 10, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $this->createLaporan(['status' => 'selesai', 'created_at' => $novTs]);
        $this->createLaporan(['status' => 'diproses', 'created_at' => $novTs]);
        $this->createLaporan(['status' => 'ditolak', 'created_at' => $novTs]);

        $respRepeating = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
        ]));
        $respRepeating->assertOk();
        $respRepeating->assertViewHas('stats', fn ($s) => $s['persentase_label'] === '33,33%');
        $respRepeating->assertSee('33,33%');
    }

    /**
     * TC37-04, TC37-05, TC37-21: Batas WIB pada mode UTC dan periode satu hari.
     */
    public function test_tc37_04_05_and_21_single_day_and_utc_wib_boundaries(): void
    {
        config(['app.timezone' => 'UTC']);

        $beforeDay = $this->createLaporan([
            'nomor_tiket' => 'INFRA-BEFORE-DAY',
            'created_at' => CarbonImmutable::create(2026, 10, 14, 16, 59, 59, 'UTC'), // 14 Okt 23:59:59 WIB
        ]);
        $startDay = $this->createLaporan([
            'nomor_tiket' => 'INFRA-START-DAY',
            'created_at' => CarbonImmutable::create(2026, 10, 14, 17, 0, 0, 'UTC'), // 15 Okt 00:00:00 WIB
        ]);
        $endDay = $this->createLaporan([
            'nomor_tiket' => 'INFRA-END-DAY',
            'created_at' => CarbonImmutable::create(2026, 10, 15, 16, 59, 59, 'UTC'), // 15 Okt 23:59:59 WIB
        ]);
        $afterDay = $this->createLaporan([
            'nomor_tiket' => 'INFRA-AFTER-DAY',
            'created_at' => CarbonImmutable::create(2026, 10, 15, 17, 0, 0, 'UTC'), // 16 Okt 00:00:00 WIB
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-15',
            'tanggal_akhir' => '2026-10-15',
        ]));

        $response->assertOk();
        $response->assertJsonPath('ringkasan.total', 2);
        $tickets = collect($response->json('data'))->pluck('nomor_tiket')->all();
        $this->assertSame([$endDay->nomor_tiket, $startDay->nomor_tiket], $tickets);
        $this->assertNotContains($beforeDay->nomor_tiket, $tickets);
        $this->assertNotContains($afterDay->nomor_tiket, $tickets);
    }

    /**
     * TC37-06, TC37-07, TC37-08: Input tanggal kosong, format/kalender invalid, dan urutan terbalik ditolak (422).
     */
    public function test_tc37_06_07_08_invalid_date_inputs_are_rejected_without_applying_period(): void
    {
        // Kosongkan tanggal mulai
        $r1 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $r1->assertStatus(422);
        $r1->assertSee('Tanggal mulai wajib diisi.');
        $r1->assertViewHas('stats', null);

        // Kosongkan tanggal akhir
        $r2 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '',
        ]));
        $r2->assertStatus(422);
        $r2->assertSee('Tanggal akhir wajib diisi.');

        // Format dan tanggal kalender tidak valid via JSON & HTML
        $r3 = $this->actingAs($this->admin)->getJson(route('admin.rekap.index', [
            'tanggal_mulai' => 'abc',
            'tanggal_akhir' => '2026-02-30',
        ]));
        $r3->assertStatus(422);
        $r3->assertJsonValidationErrors(['tanggal_mulai', 'tanggal_akhir']);
        $r3->assertJsonMissingPath('ringkasan');

        // Urutan tanggal terbalik
        $r4 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-31',
            'tanggal_akhir' => '2026-10-01',
        ]));
        $r4->assertStatus(422);
        $r4->assertSee('Tanggal mulai tidak boleh melebihi tanggal akhir.');
    }

    /**
     * TC37-09: Periode tanpa laporan menampilkan nol, pesan kosong valid, dan persentase "—".
     */
    public function test_tc37_09_empty_period_shows_zero_counts_and_em_dash_percentage(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-31',
        ]));

        $response->assertOk();
        $response->assertViewHas('stats', function ($stats) {
            return $stats['total'] === 0
                && $stats['menunggu'] === 0
                && $stats['diproses'] === 0
                && $stats['selesai'] === 0
                && $stats['ditolak'] === 0
                && $stats['persentase_label'] === '—';
        });
        $response->assertSee('Tidak ada laporan pada periode ini');
        $response->assertSee('Belum ada data');
        $response->assertSee('—');
    }

    /**
     * TC37-10, TC37-11, TC37-27: Pagination 25 laporan (20 + 5), batas halaman, dan nomor halaman invalid.
     */
    public function test_tc37_10_11_and_27_pagination_limits_and_invalid_page_handling(): void
    {
        $base = CarbonImmutable::create(2026, 10, 10, 8, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        foreach (range(1, 25) as $i) {
            $this->createLaporan([
                'nomor_tiket' => sprintf('INFRA-D25-%02d', $i),
                'status' => $i <= 5 ? 'selesai' : 'diproses',
                'created_at' => $base->addMinutes($i),
            ]);
        }

        // Halaman 1 -> 20 baris, ringkasan 25
        $p1 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 1,
        ]));
        $p1->assertOk();
        $p1->assertViewHas('laporanList', fn ($pg) => count($pg->items()) === 20 && $pg->total() === 25);
        $p1->assertViewHas('stats', fn ($s) => $s['total'] === 25 && $s['selesai'] === 5);

        // Halaman 2 -> 5 baris, ringkasan tetap 25
        $p2 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 2,
        ]));
        $p2->assertOk();
        $p2->assertViewHas('laporanList', fn ($pg) => count($pg->items()) === 5 && $pg->total() === 25);
        $p2->assertViewHas('stats', fn ($s) => $s['total'] === 25 && $s['selesai'] === 5);

        // Halaman melebihi batas (page=99) diarahkan ke halaman terakhir (page=2) (TC37-27)
        $p99 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 99,
        ]));
        $p99->assertRedirect(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 2,
        ]));

        // Nomor halaman tidak valid (0 dan teks) ditolak dengan 422 (TC37-27)
        $p0 = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 0,
        ]));
        $p0->assertStatus(422);
        $p0->assertSee('Nomor halaman tidak valid.');

        $pText = $this->actingAs($this->admin)->getJson(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 'abc',
        ]));
        $pText->assertStatus(422);
        $pText->assertJsonValidationErrors(['page']);
    }

    /**
     * TC37-13, TC37-14, TC37-15: Detail, Kembali ke Rekap mempertahankan periode & halaman, ID tidak ada, Reset.
     */
    public function test_tc37_13_14_and_15_detail_back_link_not_found_and_reset(): void
    {
        $base = CarbonImmutable::create(2026, 10, 10, 8, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $items = [];
        foreach (range(1, 22) as $i) {
            $items[] = $this->createLaporan([
                'nomor_tiket' => sprintf('INFRA-DET-%02d', $i),
                'judul' => sprintf('Judul Detail Unik %02d', $i),
                'created_at' => $base->addMinutes($i),
            ]);
        }

        // Ambil laporan tertua (ada di halaman 2)
        $target = $items[0];

        $detailResp = $this->actingAs($this->admin)->get(route('admin.rekap.show', [
            'id' => $target->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 2,
        ]));
        $detailResp->assertOk();
        $detailResp->assertSee($target->nomor_tiket);
        $detailResp->assertSee($target->judul);
        $detailResp->assertSee('Mode Baca-Saja');
        $expectedBackUrl = route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 2,
        ]);
        $detailResp->assertViewHas('backToRekapUrl', $expectedBackUrl);

        // ID tidak tersedia -> 404 tanpa membuka laporan lain (TC37-14)
        $missing = $this->actingAs($this->admin)->get(route('admin.rekap.show', ['id' => 999999]));
        $missing->assertNotFound();
        $missing->assertSee('Laporan Tidak Ditemukan');
        $missing->assertViewHas('laporan', null);
        $missing->assertViewHas('notFound', true);
        $missing->assertDontSee('dusk="detail-judul"', false);

        $nonNumeric = $this->actingAs($this->admin)->getJson(route('admin.rekap.show', ['id' => 'xyz']));
        $nonNumeric->assertNotFound();

        // Reset mengembalikan periode default bulan berjalan WIB & halaman 1 (TC37-15)
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 11, 2, 12, 0, 0, 'Asia/Jakarta'));
        $resetResp = $this->actingAs($this->admin)->get(route('admin.rekap.index'));
        $resetResp->assertOk();
        $resetResp->assertViewHas('activePeriod', [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-02',
        ]);
        $resetResp->assertViewHas('laporanList', fn ($pg) => $pg->currentPage() === 1);
    }

    /**
     * TC37-16 & TC37-17: Warga, Petugas, dan Guest ditolak pada seluruh endpoint rekap dan detail.
     */
    public function test_tc37_16_and_17_unauthorized_roles_and_guests_cannot_access_rekap_or_detail(): void
    {
        $laporan = $this->createLaporan(['nomor_tiket' => 'INFRA-SEC-001']);

        // Guest (tanpa sesi)
        $this->get(route('admin.rekap.index'))->assertRedirect(route('login'));
        $this->get(route('admin.rekap.show', $laporan->id))->assertRedirect(route('login'));
        $this->get(route('pimpinan.rekap.index'))->assertRedirect(route('login'));
        $this->get(route('pimpinan.rekap.show', $laporan->id))->assertRedirect(route('login'));
        $this->getJson(route('admin.rekap.index'))->assertUnauthorized();
        $this->getJson(route('admin.rekap.show', $laporan->id))->assertUnauthorized();

        // Warga & Petugas (HTML & JSON)
        foreach ([$this->warga, $this->petugas] as $user) {
            $this->actingAs($user)->get(route('admin.rekap.index'))->assertForbidden()->assertDontSee('INFRA-SEC-001');
            $this->actingAs($user)->get(route('admin.rekap.show', $laporan->id))->assertForbidden()->assertDontSee('INFRA-SEC-001');
            $this->actingAs($user)->get(route('pimpinan.rekap.index'))->assertForbidden()->assertDontSee('INFRA-SEC-001');
            $this->actingAs($user)->get(route('pimpinan.rekap.show', $laporan->id))->assertForbidden()->assertDontSee('INFRA-SEC-001');
            $this->actingAs($user)->getJson(route('admin.rekap.index'))->assertForbidden()->assertJsonMissingPath('data');
            $this->actingAs($user)->getJson(route('pimpinan.rekap.show', $laporan->id))->assertForbidden()->assertJsonMissingPath('data');
        }

        // Pimpinan tidak bisa akses prefix /admin/rekap
        $this->actingAs($this->pimpinan)->get(route('admin.rekap.index'))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(route('admin.rekap.show', $laporan->id))->assertForbidden();
    }

    /**
     * TC37-22 & TC37-23: Kegagalan query menampilkan gagal + Coba Lagi (bukan nol/kosong), pulih saat fault dihapus.
     */
    public function test_tc37_22_and_23_query_failure_shows_error_with_retry_and_recovers_when_cleared(): void
    {
        $ts = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $this->createLaporan(['nomor_tiket' => 'INFRA-RECOVER-001', 'status' => 'selesai', 'created_at' => $ts]);

        // Simulasikan kegagalan query sementara pada RekapService lalu pulihkan (TC37-22 & TC37-23)
        $faultyService = new class extends RekapService
        {
            public bool $shouldFail = true;

            public function getRekapData(
                array $filters = [],
                int $page = 1,
                int $perPage = self::PER_PAGE,
                ?string $storageTimezone = null
            ): array {
                if ($this->shouldFail) {
                    throw new RuntimeException('Simulated database connection failure');
                }

                return parent::getRekapData($filters, $page, $perPage, $storageTimezone);
            }
        };
        $this->app->instance(RekapService::class, $faultyService);

        $failedResp = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));

        $failedResp->assertStatus(500);
        $failedResp->assertSee('Gagal Memuat Data Rekap');
        $failedResp->assertSee('Coba Lagi');
        $failedResp->assertDontSee('Tidak ada laporan pada periode ini');
        $failedResp->assertDontSee('Periode Aktif:');

        // Hapus fault dan pilih Coba Lagi dengan URL periode yang sama
        $faultyService->shouldFail = false;

        $retryResp = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));

        $retryResp->assertOk();
        $retryResp->assertSee('INFRA-RECOVER-001');
        $retryResp->assertSee('Periode Aktif: 1–31 Oktober 2026 (WIB)');
    }

    /**
     * TC37-25 & TC37-26: Rekap bersifat baca-saja (record & timestamp tidak berubah) dan tidak membocorkan kredensial.
     */
    public function test_tc37_25_and_26_rekap_is_readonly_and_does_not_leak_sensitive_account_fields(): void
    {
        $wargaSensitif = User::factory()->create([
            'name' => 'Warga Rahasia',
            'email' => 'rahasia.warga@example.test',
            'phone' => '081299998888',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $createdAt = CarbonImmutable::create(2026, 10, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $updatedAt = CarbonImmutable::create(2026, 10, 12, 15, 30, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        $laporan = $this->createLaporan([
            'nomor_tiket' => 'INFRA-RO-001',
            'warga_id' => $wargaSensitif->id,
            'status' => 'diproses',
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        // Lakukan filter, pagination, detail, dan reset
        $indexHtml = $this->actingAs($this->admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'page' => 1,
        ]));
        $indexHtml->assertOk();
        $indexHtml->assertDontSee('rahasia.warga@example.test');
        $indexHtml->assertDontSee('081299998888');
        $indexHtml->assertDontSee($wargaSensitif->password);

        $indexJson = $this->actingAs($this->admin)->getJson(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));
        $indexJson->assertOk();
        $indexJsonStr = $indexJson->getContent();
        $this->assertStringNotContainsString('password', $indexJsonStr);
        $this->assertStringNotContainsString('remember_token', $indexJsonStr);
        $this->assertStringNotContainsString('rahasia.warga@example.test', $indexJsonStr);
        $this->assertStringNotContainsString('081299998888', $indexJsonStr);

        $detailJson = $this->actingAs($this->admin)->getJson(route('admin.rekap.show', $laporan->id));
        $detailJson->assertOk();
        $detailJsonStr = $detailJson->getContent();
        $this->assertStringNotContainsString('password', $detailJsonStr);
        $this->assertStringNotContainsString('remember_token', $detailJsonStr);
        $this->assertStringNotContainsString('rahasia.warga@example.test', $detailJsonStr);

        // Reset
        $this->actingAs($this->admin)->get(route('admin.rekap.index'))->assertOk();

        // Verifikasi record & timestamp sumber tidak berubah sedikit pun (TC37-25)
        $fresh = $laporan->fresh();
        $this->assertSame('diproses', $fresh->status);
        $this->assertSame($createdAt->format('Y-m-d H:i:s'), $fresh->created_at->format('Y-m-d H:i:s'));
        $this->assertSame($updatedAt->format('Y-m-d H:i:s'), $fresh->updated_at->format('Y-m-d H:i:s'));
    }
}

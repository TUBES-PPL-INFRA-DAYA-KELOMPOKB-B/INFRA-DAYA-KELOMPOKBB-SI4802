<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\KategoriService;
use App\Services\SkorPrioritasService;
use App\Services\UpvoteService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian Fitur PBI-42: Perhitungan Skor Prioritas.
 * Mengacu pada PRD INFRA-DAYA PBI-42 (FR-42-01 s/d FR-42-07 & AC-42-01 s/d AC-42-07).
 */
class PBI42SkorPrioritasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $wargaPelapor;

    private User $wargaPendukung1;

    private User $wargaPendukung2;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategoriKritis;

    private KategoriInfrastruktur $kategoriRendah;

    private SkorPrioritasService $skorService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skorService = app(SkorPrioritasService::class);

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->wargaPelapor = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->wargaPendukung1 = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->wargaPendukung2 = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-42', 'nama_kecamatan' => 'Coblong']);
        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-42-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategoriKritis = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jembatan Retak',
            'deskripsi' => 'Kerusakan struktural jembatan',
            'tingkat_keparahan_default' => 'kritis', // bobot_prioritas = 4
        ]);

        $this->kategoriRendah = KategoriInfrastruktur::create([
            'nama_kategori' => 'Cat Marka Pudar',
            'deskripsi' => 'Pemeliharaan marka jalan',
            'tingkat_keparahan_default' => 'rendah', // bobot_prioritas = 1
        ]);
    }

    private function createLaporan(array $overrides = []): LaporanKerusakan
    {
        return LaporanKerusakan::create(array_merge([
            'nomor_tiket' => 'INFRA-'.uniqid(),
            'warga_id' => $this->wargaPelapor->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategoriKritis->id,
            'judul' => 'Jembatan Retak Parah',
            'deskripsi_kondisi' => 'Retakan besar pada badan jembatan utama.',
            'latitude' => -6.8850,
            'longitude' => 107.6130,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ], $overrides));
    }

    /**
     * Validasi struktur kolom database pada laporan_kerusakan.
     */
    public function test_database_schema_has_skor_prioritas_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('laporan_kerusakan', [
            'skor_prioritas',
            'skor_prioritas_status',
            'skor_prioritas_rincian',
            'skor_prioritas_updated_at',
        ]));
    }

    /**
     * AC-42-01, AC-42-02, AC-42-03: Menghitung skor sesuai formula, bobot kategori, usia laporan, dan upvote,
     * serta memastikan input yang sama menghasilkan skor yang konsisten.
     */
    public function test_calculates_priority_score_accurately_and_consistently_from_configured_factors(): void
    {
        $referenceNow = Carbon::create(2026, 12, 15, 12, 0, 0);
        $laporan = $this->createLaporan([
            'kategori_id' => $this->kategoriKritis->id, // bobot_prioritas = 4 -> norm 100
        ]);
        $laporan->forceFill(['created_at' => $referenceNow->copy()->subDays(15)])->saveQuietly();

        // Tambahkan 10 upvote (cap = 20 -> norm 50)
        for ($i = 0; $i < 10; $i++) {
            $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
            \App\Models\Upvote::withoutEvents(function () use ($laporan, $warga) {
                \App\Models\Upvote::create([
                    'laporan_id' => $laporan->id,
                    'warga_id' => $warga->id,
                ]);
            });
        }

        // Hitung ulang:
        // Kategori: (4/4 * 100) * 0.45 = 45.00
        // Upvote:   (10/20 * 100) * 0.30 = 15.00
        // Usia:     (15/30 * 100) * 0.25 = 12.50
        // Total = 72.50
        $hasil1 = $this->skorService->hitungSkor($laporan->fresh(['kategori']), $referenceNow);
        $hasil2 = $this->skorService->hitungSkor($laporan->fresh(['kategori']), $referenceNow);

        $this->assertEquals(SkorPrioritasService::STATUS_VALID, $hasil1['status']);
        $this->assertEquals(72.50, $hasil1['skor']);
        $this->assertEquals($hasil1['skor'], $hasil2['skor']);
        $this->assertEquals(4, $hasil1['rincian']['factors']['kategori_bobot']['raw_value']);
        $this->assertEquals(10, $hasil1['rincian']['factors']['upvote']['raw_value']);
        $this->assertEquals(15.0, $hasil1['rincian']['factors']['usia_laporan']['raw_value']);
    }

    /**
     * AC-42-05: Perubahan jumlah upvote melalui PBI-40 otomatis memperbarui skor prioritas laporan.
     */
    public function test_score_updates_automatically_when_upvote_changes(): void
    {
        $laporan = $this->createLaporan(['kategori_id' => $this->kategoriRendah->id]);
        $skorAwal = (float) $laporan->fresh()->skor_prioritas;

        $upvoteService = app(UpvoteService::class);
        $upvoteService->upvote($laporan->id, $this->wargaPendukung1);

        $laporanSetelahUpvote = $laporan->fresh();
        $this->assertGreaterThan($skorAwal, (float) $laporanSetelahUpvote->skor_prioritas);

        // Pembatalan upvote menurunkan kembali skor
        $upvoteService->cancelUpvote($laporan->id, $this->wargaPendukung1);
        $laporanSetelahBatal = $laporan->fresh();
        $this->assertLessThan((float) $laporanSetelahUpvote->skor_prioritas, (float) $laporanSetelahBatal->skor_prioritas);
    }

    /**
     * AC-42-05: Perubahan usia laporan meningkatkan skor secara proporsional hingga batas cap normalisasi.
     */
    public function test_report_age_progression_affects_score_up_to_cap(): void
    {
        $now = Carbon::create(2026, 12, 15, 12, 0, 0);
        $laporan = $this->createLaporan(['kategori_id' => $this->kategoriRendah->id]);

        $laporan->forceFill(['created_at' => $now->copy()])->saveQuietly();
        $skorHari0 = $this->skorService->hitungSkor($laporan, $now)['skor'];

        $laporan->forceFill(['created_at' => $now->copy()->subDays(15)])->saveQuietly();
        $skorHari15 = $this->skorService->hitungSkor($laporan, $now)['skor'];

        $laporan->forceFill(['created_at' => $now->copy()->subDays(30)])->saveQuietly();
        $skorHari30 = $this->skorService->hitungSkor($laporan, $now)['skor'];

        $laporan->forceFill(['created_at' => $now->copy()->subDays(90)])->saveQuietly();
        $skorHari90 = $this->skorService->hitungSkor($laporan, $now)['skor'];

        $this->assertLessThan($skorHari15, $skorHari0);
        $this->assertLessThan($skorHari30, $skorHari15);
        // Melewati batas normalisasi cap_days (30 hari) nilai kontribusi usia tetap capped
        $this->assertEquals($skorHari30, $skorHari90);
    }

    /**
     * AC-42-05: Perubahan bobot_prioritas pada kategori infrastruktur otomatis memperbarui skor seluruh laporan terkait.
     */
    public function test_score_updates_automatically_when_category_weight_changes(): void
    {
        $laporan = $this->createLaporan(['kategori_id' => $this->kategoriRendah->id]);
        $skorSebelum = (float) $laporan->fresh()->skor_prioritas;

        // Ubah tingkat keparahan kategori dari rendah (1) ke kritis (4) via KategoriService
        app(KategoriService::class)->updateKategori($this->kategoriRendah->id, [
            'nama_kategori' => $this->kategoriRendah->nama_kategori,
            'tingkat_keparahan_default' => 'kritis',
        ]);

        $laporan->refresh();
        $this->assertGreaterThan($skorSebelum, (float) $laporan->skor_prioritas);
        // Kenaikan dari bobot 1 (25*0.45=11.25) ke bobot 4 (100*0.45=45.00) -> selisih +33.75
        $this->assertEqualsWithDelta($skorSebelum + 33.75, (float) $laporan->skor_prioritas, 0.05);
    }

    /**
     * Faktor tingkat keparahan dapat diaktifkan melalui konfigurasi dan dihitung dengan benar.
     */
    public function test_optional_tingkat_keparahan_factor_works_when_enabled_in_config(): void
    {
        config([
            'infradaya.skor_prioritas.factors' => [
                'kategori_bobot' => ['enabled' => true, 'weight' => 0.40, 'max_value' => 4],
                'upvote' => ['enabled' => true, 'weight' => 0.20, 'cap' => 20],
                'usia_laporan' => ['enabled' => true, 'weight' => 0.20, 'cap_days' => 30],
                'tingkat_keparahan' => ['enabled' => true, 'weight' => 0.20, 'max_value' => 4],
            ],
        ]);

        $now = Carbon::create(2026, 12, 15, 12, 0, 0);
        $laporan = $this->createLaporan(['kategori_id' => $this->kategoriKritis->id]);
        $laporan->forceFill(['created_at' => $now])->saveQuietly();
        // Set atribut tingkat_keparahan = tinggi (3/4 = 75 -> 75 * 0.20 = 15.00)
        $laporan->setAttribute('tingkat_keparahan', 'tinggi');

        $hasil = $this->skorService->hitungSkor($laporan, $now);

        // Kategori: 100 * 0.40 = 40.00; Upvote: 0; Usia: 0; Keparahan: 75 * 0.20 = 15.00 -> Total 55.00
        $this->assertEquals(SkorPrioritasService::STATUS_VALID, $hasil['status']);
        $this->assertEquals(55.00, $hasil['skor']);
    }

    /**
     * AC-42-06: Menangani konfigurasi bobot yang belum lengkap atau tidak valid tanpa menghasilkan skor menyesatkan.
     */
    public function test_incomplete_or_unconfigured_weights_return_unavailable_status(): void
    {
        $laporan = $this->createLaporan();

        // Kasus 1: formula_configured = false
        config(['infradaya.skor_prioritas.formula_configured' => false]);
        $res1 = $this->skorService->hitungSkor($laporan);
        $this->assertEquals(SkorPrioritasService::STATUS_KONFIGURASI_TIDAK_LENGKAP, $res1['status']);
        $this->assertNull($res1['skor']);

        // Kasus 2: Total bobot tidak sama dengan 1.00
        config([
            'infradaya.skor_prioritas.formula_configured' => true,
            'infradaya.skor_prioritas.factors.kategori_bobot.weight' => 0.90,
        ]);
        $res2 = $this->skorService->hitungSkor($laporan);
        $this->assertEquals(SkorPrioritasService::STATUS_KONFIGURASI_TIDAK_LENGKAP, $res2['status']);
        $this->assertNull($res2['skor']);

        // Kasus 3: Faktor tidak resmi diaktifkan tanpa approved_rule
        config([
            'infradaya.skor_prioritas.factors.duplikat' => ['enabled' => true, 'weight' => 0.10],
        ]);
        $res3 = $this->skorService->hitungSkor($laporan);
        $this->assertEquals(SkorPrioritasService::STATUS_KONFIGURASI_TIDAK_LENGKAP, $res3['status']);
        $this->assertNull($res3['skor']);
    }

    /**
     * AC-42-06: Menangani data faktor yang tidak lengkap atau bernilai tidak valid.
     */
    public function test_incomplete_or_invalid_factor_data_returns_data_tidak_lengkap(): void
    {
        $laporan = $this->createLaporan();

        // Simulasikan created_at null
        $laporan->created_at = null;
        $resMissingDate = $this->skorService->hitungSkor($laporan);
        $this->assertEquals(SkorPrioritasService::STATUS_DATA_TIDAK_LENGKAP, $resMissingDate['status']);
        $this->assertNull($resMissingDate['skor']);

        // Simulasikan bobot kategori invalid di luar rentang (misal 99)
        $laporan2 = $this->createLaporan();
        $laporan2->kategori->bobot_prioritas = 99;
        $resInvalidWeight = $this->skorService->hitungSkor($laporan2);
        $this->assertEquals(SkorPrioritasService::STATUS_DATA_TIDAK_LENGKAP, $resInvalidWeight['status']);
        $this->assertNull($resInvalidWeight['skor']);
    }

    /**
     * AC-42-06: Kegagalan perhitungan tidak menimpa skor valid yang sudah tersimpan sebelumnya.
     */
    public function test_calculation_failure_preserves_previously_valid_score(): void
    {
        $laporan = $this->createLaporan(['kategori_id' => $this->kategoriKritis->id]);
        $skorValidAwal = (float) $laporan->fresh()->skor_prioritas;
        $this->assertGreaterThan(0, $skorValidAwal);

        // Mock SkorPrioritasService::hitungSkor melempar exception saat recalculate via partial mock
        $failingService = $this->partialMock(SkorPrioritasService::class, function ($mock) {
            $mock->shouldReceive('hitungSkor')->once()->andThrow(new Exception('Simulasi kegagalan perhitungan.'));
        });

        $result = $failingService->hitungDanSimpan($laporan->fresh());

        $laporanDb = $laporan->fresh();
        $this->assertEquals(SkorPrioritasService::STATUS_VALID, $laporanDb->skor_prioritas_status);
        $this->assertEquals($skorValidAwal, (float) $laporanDb->skor_prioritas);
        $this->assertEquals($skorValidAwal, (float) $result->skor_prioritas);
    }

    /**
     * AC-42-07: Perhitungan skor TIDAK boleh otomatis mengubah kolom `prioritas` resmi milik Admin DSDABM.
     */
    public function test_score_calculation_never_overwrites_admin_official_prioritas(): void
    {
        $laporan = $this->createLaporan([
            'kategori_id' => $this->kategoriKritis->id, // skor tinggi
            'prioritas' => 'rendah', // keputusan Admin tetap rendah
        ]);

        // Tambah upvote agar skor semakin tinggi
        app(UpvoteService::class)->upvote($laporan->id, $this->wargaPendukung1);
        app(UpvoteService::class)->upvote($laporan->id, $this->wargaPendukung2);

        $laporan->refresh();
        $this->assertGreaterThan(40, (float) $laporan->skor_prioritas);
        $this->assertEquals('rendah', $laporan->prioritas);

        // Admin tetap bisa mengubah prioritas akhir sesuai kewenangannya
        $this->actingAs($this->admin)
            ->post(route('admin.verifikasi.setujui', $laporan->id), [
                'prioritas' => 'sedang',
                'catatan_verifikator' => 'Keputusan akhir Admin adalah Sedang.',
            ])
            ->assertRedirect(route('admin.verifikasi.show', $laporan->id));

        $this->assertEquals('sedang', $laporan->fresh()->prioritas);
    }

    /**
     * AC-42-04 & FR-42-04: Admin dapat melihat skor pada daftar/detail dan mengurutkan berdasarkan skor,
     * sementara urutan bawaan tetap tidak berubah sebelum disetujui.
     */
    public function test_admin_can_view_and_optionally_sort_by_score_while_default_order_unchanged(): void
    {
        $lapRendah = $this->createLaporan([
            'nomor_tiket' => 'INFRA-RENDAH',
            'judul' => 'Marka Jalan Pudar',
            'kategori_id' => $this->kategoriRendah->id,
            'status' => 'diproses',
        ]);
        $lapTinggi = $this->createLaporan([
            'nomor_tiket' => 'INFRA-TINGGI',
            'judul' => 'Jembatan Ambruk Kritis',
            'kategori_id' => $this->kategoriKritis->id,
            'status' => 'menunggu_verifikasi',
        ]);

        // Daftar default & detail
        $indexRes = $this->actingAs($this->admin)->get(route('admin.verifikasi.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Skor Pendukung');
        $indexRes->assertSee(number_format((float) $lapTinggi->fresh()->skor_prioritas, 2));

        $detailRes = $this->actingAs($this->admin)->get(route('admin.verifikasi.show', $lapTinggi->id));
        $detailRes->assertOk();
        $detailRes->assertSee('Skor Prioritas Pendukung');
        $detailRes->assertSee(number_format((float) $lapTinggi->fresh()->skor_prioritas, 2));

        // Sort tertinggi -> Jembatan Ambruk Kritis muncul lebih dulu daripada Marka Jalan Pudar
        $sortedDesc = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', ['sort' => 'skor_tertinggi']));
        $sortedDesc->assertOk();
        $sortedDesc->assertSeeInOrder(['INFRA-TINGGI', 'INFRA-RENDAH']);

        // Sort terendah -> Marka Jalan Pudar muncul lebih dulu
        $sortedAsc = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', ['sort' => 'skor_terendah']));
        $sortedAsc->assertOk();
        $sortedAsc->assertSeeInOrder(['INFRA-RENDAH', 'INFRA-TINGGI']);
    }

    /**
     * RBAC: Hanya Admin DSDABM yang dapat mengakses aksi hitung ulang skor prioritas.
     */
    public function test_non_admin_cannot_trigger_priority_score_recalculation(): void
    {
        $laporan = $this->createLaporan();

        $this->actingAs($this->wargaPelapor)
            ->post(route('admin.verifikasi.hitung-skor', $laporan->id))
            ->assertStatus(403);

        $this->actingAs($this->wargaPelapor)
            ->post(route('admin.verifikasi.hitung-semua-skor'))
            ->assertStatus(403);
    }
}

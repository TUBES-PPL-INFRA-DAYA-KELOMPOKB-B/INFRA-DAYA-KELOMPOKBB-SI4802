<?php

namespace Tests\Feature;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\SlaStandar;
use App\Models\User;
use App\Services\SlaCapaianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Pbi31GrafikCapaianSlaTest extends TestCase
{
    use RefreshDatabase;

    private User $pimpinan;

    private User $admin;

    private User $petugas;

    private User $warga;

    private Kecamatan $kecamatan;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategoriJalan;

    private KategoriInfrastruktur $kategoriDrainase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pimpinan = User::factory()->create(['role' => 'pimpinan', 'is_active' => true]);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $this->kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-31',
            'nama_kecamatan' => 'Coblong',
        ]);
        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $this->kecamatan->id,
            'kode_kelurahan' => 'BDG-31-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Kerusakan saluran air',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        SlaStandar::create([
            'kategori_id' => $this->kategoriJalan->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 72,
            'updated_by' => $this->admin->id,
        ]);

        SlaStandar::create([
            'kategori_id' => $this->kategoriDrainase->id,
            'target_respon_jam' => 12,
            'target_selesai_jam' => 48,
            'updated_by' => $this->admin->id,
        ]);
    }

    private function createLaporanDenganSla(
        Carbon $createdAt,
        string $status,
        KategoriInfrastruktur $kategori,
        ?int $responJam = null,
        ?int $selesaiJam = null
    ): LaporanKerusakan {
        $selesaiAt = $selesaiJam !== null ? (clone $createdAt)->addHours($selesaiJam) : null;

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.$createdAt->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Uji SLA '.uniqid(),
            'deskripsi_kondisi' => 'Kondisi pengujian PBI-31.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
            'selesai_at' => $selesaiAt,
        ]);

        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        if ($responJam !== null) {
            $disposisi = DisposisiPenugasan::create([
                'nomor_surat_tugas' => 'SPT-'.$createdAt->format('Ymd').'-'.fake()->unique()->numerify('####'),
                'laporan_id' => $laporan->id,
                'admin_id' => $this->admin->id,
                'petugas_id' => $this->petugas->id,
                'tanggal_disposisi' => (clone $createdAt)->addHours($responJam),
                'tenggat_waktu' => (clone $createdAt)->addHours(72)->toDateString(),
                'catatan_instruksi' => 'Instruksi pengujian SLA.',
                'status_penugasan' => $status === 'selesai' ? 'selesai' : 'sedang_dikerjakan',
            ]);

            if ($status === 'selesai' && $selesaiAt !== null) {
                HasilPerbaikan::create([
                    'disposisi_id' => $disposisi->id,
                    'petugas_id' => $this->petugas->id,
                    'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
                    'catatan_perbaikan' => 'Perbaikan tuntas.',
                    'tanggal_selesai' => $selesaiAt,
                ]);
            }
        }

        return $laporan->fresh();
    }

    // =========================================================================
    // 1. OTORISASI ROLE (PRD Bagian 5 & 7.2: Admin & Pimpinan boleh; Warga/Petugas 403)
    // =========================================================================

    public function test_guest_diarahkan_ke_login_saat_mengakses_dashboard_sla(): void
    {
        $this->get(route('sla.index'))->assertRedirect(route('login'));
        $this->get(route('sla.data'))->assertRedirect(route('login'));
        $this->get(route('pimpinan.sla.index'))->assertRedirect(route('login'));
    }

    public function test_admin_dan_pimpinan_dapat_mengakses_dashboard_sla_dan_json_data(): void
    {
        foreach ([$this->admin, $this->pimpinan] as $user) {
            $this->actingAs($user)
                ->get(route('sla.index'))
                ->assertOk()
                ->assertViewIs('pimpinan.sla.index')
                ->assertSee('Grafik Capaian SLA')
                ->assertSee('Total Laporan Terukur');

            $this->actingAs($user)
                ->get(route('pimpinan.sla.index'))
                ->assertOk()
                ->assertViewIs('pimpinan.sla.index');

            $this->actingAs($user)
                ->getJson(route('sla.data'))
                ->assertOk()
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'periode',
                        'ringkasan' => ['total_terukur', 'memenuhi_sla', 'melewati_sla', 'capaian_persen', 'capaian_label'],
                        'charts' => ['bar_per_kategori', 'donat_penyelesaian'],
                        'kategori_detail',
                    ],
                ]);
        }
    }

    public function test_warga_dan_petugas_ditolak_403_pada_rute_dashboard_sla(): void
    {
        foreach ([$this->warga, $this->petugas] as $user) {
            $this->actingAs($user)->get(route('sla.index'))->assertForbidden();
            $this->actingAs($user)->get(route('sla.data'))->assertForbidden();
            $this->actingAs($user)->get(route('pimpinan.sla.index'))->assertForbidden();
        }
    }

    // =========================================================================
    // 2. T-31.1: 10 LAPORAN TERUKUR, 8 MEMENUHI TARGET -> CAPAIAN 80%
    // =========================================================================

    public function test_t31_1_sepuluh_laporan_terukur_delapan_memenuhi_menampilkan_80_persen(): void
    {
        $base = now()->subDays(5)->startOfDay()->addHours(8);

        // 8 laporan memenuhi target kategori Jalan (respon <= 24j, selesai <= 72j)
        for ($i = 0; $i < 8; $i++) {
            $this->createLaporanDenganSla($base, 'selesai', $this->kategoriJalan, 10, 48);
        }

        // 2 laporan melewati target kategori Jalan (respon 30j > 24j, selesai 96j > 72j)
        for ($i = 0; $i < 2; $i++) {
            $this->createLaporanDenganSla($base, 'selesai', $this->kategoriJalan, 30, 96);
        }

        $response = $this->actingAs($this->admin)->get(route('sla.index'));
        $response->assertOk();
        $sla = $response->viewData('slaData');

        $this->assertSame(10, $sla['ringkasan']['total_terukur']);
        $this->assertSame(8, $sla['ringkasan']['memenuhi_sla']);
        $this->assertSame(2, $sla['ringkasan']['melewati_sla']);
        $this->assertSame(80.0, $sla['ringkasan']['capaian_persen']);
        $this->assertSame('80%', $sla['ringkasan']['capaian_label']);
        $this->assertSame(80.0, $sla['ringkasan']['capaian_respon_persen']);

        $response->assertSee('80%');
    }

    // =========================================================================
    // 3. T-31.2: WAKTU AKTUAL TEPAT SAMA DENGAN TARGET -> MEMENUHI SLA
    // =========================================================================

    public function test_t31_2_waktu_aktual_tepat_sama_dengan_target_dihitung_memenuhi_sla(): void
    {
        // Kategori Drainase: target_respon_jam = 12, target_selesai_jam = 48
        $base = now()->subDays(3)->startOfDay()->addHours(9);
        $this->createLaporanDenganSla($base, 'selesai', $this->kategoriDrainase, 12, 48);

        $service = app(SlaCapaianService::class);
        $periode = $service->resolvePeriode('30_hari');
        $data = $service->getCapaianSlaData($periode['start'], $periode['end'], $periode);

        $this->assertSame(1, $data['ringkasan']['total_terukur']);
        $this->assertSame(1, $data['ringkasan']['memenuhi_respon']);
        $this->assertSame(1, $data['ringkasan']['memenuhi_sla']);
        $this->assertSame(100.0, $data['ringkasan']['capaian_persen']);
        $this->assertSame('100%', $data['ringkasan']['capaian_label']);
    }

    // =========================================================================
    // 4. T-31.3: GANTI FILTER PERIODE (7_HARI, 30_HARI, BULAN_INI, KUSTOM)
    // =========================================================================

    public function test_t31_3_filter_periode_memperbarui_kartu_dan_grafik_sesuai_rentang(): void
    {
        // 1 laporan 2 hari lalu (memenuhi SLA: 100%)
        $this->createLaporanDenganSla(now()->subDays(2), 'selesai', $this->kategoriJalan, 6, 24);

        // 1 laporan 20 hari lalu (melewati SLA: 0%)
        $this->createLaporanDenganSla(now()->subDays(20), 'selesai', $this->kategoriJalan, 40, 120);

        // Filter 7 hari terakhir -> hanya laporan 2 hari lalu -> 100%
        $resp7 = $this->actingAs($this->pimpinan)->getJson(route('sla.data', ['periode' => '7_hari']));
        $resp7->assertOk()
            ->assertJsonPath('data.ringkasan.total_terukur', 1)
            ->assertJsonPath('data.ringkasan.capaian_label', '100%');

        // Filter 30 hari terakhir -> kedua laporan ikut -> 50%
        $resp30 = $this->actingAs($this->pimpinan)->getJson(route('sla.data', ['periode' => '30_hari']));
        $resp30->assertOk()
            ->assertJsonPath('data.ringkasan.total_terukur', 2)
            ->assertJsonPath('data.ringkasan.capaian_label', '50%');

        // Filter rentang tanggal kustom (25 s/d 15 hari lalu) -> hanya laporan 20 hari lalu -> 0%
        $respKustom = $this->actingAs($this->pimpinan)->getJson(route('sla.data', [
            'periode' => 'kustom',
            'tanggal_mulai' => now()->subDays(25)->toDateString(),
            'tanggal_akhir' => now()->subDays(15)->toDateString(),
        ]));
        $respKustom->assertOk()
            ->assertJsonPath('data.ringkasan.total_terukur', 1)
            ->assertJsonPath('data.ringkasan.capaian_label', '0%');
    }

    // =========================================================================
    // 5. T-31.4: PERIODE TANPA DATA -> "Tidak ada data pada periode ini"
    // =========================================================================

    public function test_t31_4_periode_tanpa_data_menampilkan_pesan_kosong(): void
    {
        $response = $this->actingAs($this->pimpinan)->get(route('sla.index', [
            'periode' => 'kustom',
            'tanggal_mulai' => '2024-01-01',
            'tanggal_akhir' => '2024-01-31',
        ]));

        $response->assertOk();
        $response->assertSee('Tidak ada data pada periode ini');
        $response->assertSee('Tidak ada data');

        $sla = $response->viewData('slaData');
        $this->assertFalse($sla['ringkasan']['has_data']);
        $this->assertSame(0, $sla['ringkasan']['total_terukur']);
        $this->assertNull($sla['ringkasan']['capaian_persen']);
    }

    // =========================================================================
    // 6. T-31.5: LAPORAN MENUNGGU VERIFIKASI & DITOLAK TIDAK DIHITUNG
    // =========================================================================

    public function test_t31_5_laporan_menunggu_verifikasi_dan_ditolak_tidak_dihitung(): void
    {
        $now = now()->subDays(2);

        // Tidak boleh dihitung:
        $this->createLaporanDenganSla($now, 'menunggu_verifikasi', $this->kategoriJalan);
        $this->createLaporanDenganSla($now, 'ditolak', $this->kategoriJalan);
        $this->createLaporanDenganSla($now, 'dibatalkan', $this->kategoriJalan);

        // Hanya 1 laporan terukur (selesai tepat waktu):
        $this->createLaporanDenganSla($now, 'selesai', $this->kategoriJalan, 5, 20);

        $resp = $this->actingAs($this->admin)->getJson(route('sla.data', ['periode' => '30_hari']));
        $resp->assertOk()
            ->assertJsonPath('data.ringkasan.total_terukur', 1)
            ->assertJsonPath('data.ringkasan.memenuhi_sla', 1)
            ->assertJsonPath('data.ringkasan.capaian_label', '100%');
    }

    public function test_validasi_menolak_rentang_kustom_terbalik(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('sla.index'))
            ->get(route('sla.index', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-12-20',
                'tanggal_akhir' => '2026-12-01',
            ]));

        $response->assertRedirect(route('sla.index'));
        $response->assertSessionHasErrors('tanggal_akhir');
    }
}

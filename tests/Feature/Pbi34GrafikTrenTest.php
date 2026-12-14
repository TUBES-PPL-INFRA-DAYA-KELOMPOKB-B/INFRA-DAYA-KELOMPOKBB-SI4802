<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test PBI-34: Grafik Tren per Periode (IFD-35)
 * Mencakup TC04-01 sampai TC04-13 dan Skenario TS04-01 sampai TS04-09.
 */
class Pbi34GrafikTrenTest extends TestCase
{
    use RefreshDatabase;

    private User $pim1;

    private User $adm1;

    private User $warga;

    private User $petugas;

    private Kecamatan $kecamatan;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategori;

    private LaporanKerusakan $lap1;

    private LaporanKerusakan $lap2;

    private LaporanKerusakan $lap3;

    private LaporanKerusakan $lap4;

    protected function setUp(): void
    {
        parent::setUp();

        // Fixtures Akun Pengguna (Bagian 7 PBI-34)
        $this->pim1 = User::factory()->create([
            'name' => 'Pimpinan DSDABM PIM1',
            'email' => 'pim1@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $this->adm1 = User::factory()->create([
            'name' => 'Admin DSDABM ADM1',
            'email' => 'adm1@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->warga = User::factory()->create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.pbi34@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->petugas = User::factory()->create([
            'name' => 'Petugas Lapangan',
            'email' => 'petugas.pbi34@test.com',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->kecamatan = Kecamatan::create([
            'kode_kecamatan' => '32.73.01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $this->kecamatan->id,
            'kode_kelurahan' => '32.73.01.1001',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Kerusakan jalan berlubang',
            'bobot_prioritas' => 3,
        ]);

        // Fixtures Laporan (Bagian 7 PBI-34): LAP1..LAP4 pada 1, 2, 3, 5 November 2026
        $this->lap1 = $this->createLaporanAt('INFRA-001', 'Lubang Jalan Dago 1', '2026-11-01 08:30:00', 'menunggu_verifikasi');
        $this->lap2 = $this->createLaporanAt('INFRA-002', 'Lubang Jalan Dago 2', '2026-11-02 10:15:00', 'diproses');
        $this->lap3 = $this->createLaporanAt('INFRA-003', 'Drainase Tersumbat 3', '2026-11-03 14:45:00', 'selesai');
        $this->lap4 = $this->createLaporanAt('INFRA-004', 'Trotoar Rusak 4', '2026-11-05 16:00:00', 'selesai');
    }

    private function createLaporanAt(string $tiket, string $judul, string $createdAt, string $status = 'menunggu_verifikasi'): LaporanKerusakan
    {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => $judul,
            'deskripsi_kondisi' => 'Deskripsi kerusakan untuk pengujian PBI-34.',
            'latitude' => -6.8850000,
            'longitude' => 107.6150000,
            'foto_bukti_sebelum' => 'laporan/sebelum/test.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
        ]);

        $lap->timestamps = false;
        $lap->created_at = Carbon::parse($createdAt, config('app.timezone'));
        $lap->updated_at = Carbon::parse('2026-12-20 12:00:00', config('app.timezone')); // Berbeda dengan created_at untuk uji AC04-03
        $lap->save();

        return $lap->fresh();
    }

    /**
     * TC04-01 (Normal) | TS04-01: PIM1 membuka halaman Dashboard Analitik dan melihat grafik tren laporan.
     */
    public function test_tc04_01_pimpinan_dapat_membuka_dashboard_analitik_dan_melihat_grafik_tren(): void
    {
        $response = $this->actingAs($this->pim1)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertSee('Grafik Tren Laporan per Periode');
        $response->assertSee('Periode: Bulanan');
        $response->assertSee('Total Aduan: 4 Laporan');
        $response->assertSee('November 2026');
    }

    /**
     * TC04-02 (Normal) | TS04-02: PIM1 memilih periode harian (PERIODE_HARIAN: 1-5 Nov 2026).
     */
    public function test_tc04_02_filter_periode_harian_mengelompokkan_berdasarkan_tanggal(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'harian',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-05',
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.periode', 'harian')
            ->assertJsonPath('data.periode_label', 'Harian')
            ->assertJsonPath('data.total_laporan', 4)
            ->assertJsonPath('data.labels', [
                '1 November 2026',
                '2 November 2026',
                '3 November 2026',
                '4 November 2026',
                '5 November 2026',
            ])
            ->assertJsonPath('data.masuk', [1, 1, 1, 0, 1]);
    }

    /**
     * TC04-03 (Normal) | TS04-02: PIM1 memilih periode mingguan (PERIODE_MINGGUAN: minggu pertama Nov 2026).
     */
    public function test_tc04_03_filter_periode_mingguan_mengelompokkan_berdasarkan_minggu(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'mingguan',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-07',
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.periode', 'mingguan')
            ->assertJsonPath('data.periode_label', 'Mingguan')
            ->assertJsonPath('data.total_laporan', 4)
            ->assertJsonPath('data.labels', ['Minggu ke-1 (November 2026)'])
            ->assertJsonPath('data.masuk', [4]);
    }

    /**
     * TC04-04 (Normal) | TS04-02: PIM1 memilih periode bulanan (PERIODE_BULANAN: November 2026).
     */
    public function test_tc04_04_filter_periode_bulanan_mengelompokkan_berdasarkan_bulan(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'bulanan',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.periode', 'bulanan')
            ->assertJsonPath('data.periode_label', 'Bulanan')
            ->assertJsonPath('data.total_laporan', 4)
            ->assertJsonPath('data.labels', ['November 2026'])
            ->assertJsonPath('data.masuk', [4]);
    }

    /**
     * TC04-05 (Normal) | TS04-02: PIM1 memilih periode tahunan (PERIODE_TAHUNAN: Tahun 2026).
     */
    public function test_tc04_05_filter_periode_tahunan_mengelompokkan_berdasarkan_tahun(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'tahunan',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_akhir' => '2026-12-31',
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.periode', 'tahunan')
            ->assertJsonPath('data.periode_label', 'Tahunan')
            ->assertJsonPath('data.total_laporan', 4)
            ->assertJsonPath('data.labels', ['2026'])
            ->assertJsonPath('data.masuk', [4]);
    }

    /**
     * TC04-06 (Normal) | TS04-03: PIM1 memilih rentang tanggal tertentu (1-3 Nov 2026 hanya mencakup LAP1..LAP3).
     */
    public function test_tc04_06_filter_rentang_tanggal_tertentu_hanya_mengambil_laporan_dalam_rentang(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'harian',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-03',
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('data.total_laporan', 3)
            ->assertJsonPath('data.labels', [
                '1 November 2026',
                '2 November 2026',
                '3 November 2026',
            ])
            ->assertJsonPath('data.masuk', [1, 1, 1]);
    }

    /**
     * TC04-07 (Normal) | TS04-04: Memeriksa total 4 laporan (LAP1, LAP2, LAP3, LAP4) dengan pengelompokan akurat.
     */
    public function test_tc04_07_menghitung_total_empat_laporan_dengan_pengelompokan_tanggal_akurat(): void
    {
        $response = $this->actingAs($this->pim1)->get(route('dashboard', [
            'periode' => 'harian',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-05',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Total Aduan: 4 Laporan');
        $response->assertSee('1 November 2026:');
        $response->assertSee('2 November 2026:');
        $response->assertSee('3 November 2026:');
        $response->assertSee('5 November 2026:');
    }

    /**
     * TC04-08 (Normal) | TS04-05: Mengubah jenis periode dari harian menjadi bulanan memperbarui grafik.
     */
    public function test_tc04_08_mengubah_jenis_periode_dari_harian_menjadi_bulanan(): void
    {
        $harian = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'harian',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-05',
        ]));

        $harian->assertStatus(200)
            ->assertJsonPath('data.periode', 'harian')
            ->assertJsonCount(5, 'data.labels');

        $bulanan = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'bulanan',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-05',
        ]));

        $bulanan->assertStatus(200)
            ->assertJsonPath('data.periode', 'bulanan')
            ->assertJsonPath('data.labels', ['November 2026'])
            ->assertJsonPath('data.masuk', [4]);
    }

    /**
     * TC04-09 (Exception) | TS04-06: Memilih rentang tanggal tanpa laporan (PERIODE_KOSONG).
     */
    public function test_tc04_09_rentang_tanggal_tanpa_laporan_menampilkan_informasi_data_kosong(): void
    {
        $jsonResp = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'harian',
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-05',
        ]));

        $jsonResp->assertStatus(200)
            ->assertJsonPath('data.is_empty', true)
            ->assertJsonPath('data.total_laporan', 0)
            ->assertJsonPath('message', 'Belum terdapat data laporan pada periode yang dipilih.');

        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'periode' => 'harian',
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-05',
        ]));

        $pageResp->assertStatus(200)
            ->assertSee('Belum terdapat data laporan pada periode yang dipilih.');
    }

    /**
     * TC04-10 (Exception) | TS04-06: Rentang tanggal tidak valid (awal > akhir dan format salah).
     */
    public function test_tc04_10_rentang_tanggal_tidak_valid_ditolak_dengan_pesan_kesalahan(): void
    {
        // Kasus 1: Tanggal awal > tanggal akhir
        $invalidRange = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'harian',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_akhir' => '2026-11-01',
        ]));

        $invalidRange->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');

        // Kasus 2: Format tanggal tidak valid
        $invalidFormat = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'harian',
            'tanggal_mulai' => 'bukan-tanggal',
            'tanggal_akhir' => '2026-11-05',
        ]));

        $invalidFormat->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Format rentang tanggal tidak valid.');

        // Kasus 3: Tampilan HTML halaman dashboard menampilkan pesan error
        $htmlResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'periode' => 'harian',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_akhir' => '2026-11-01',
        ]));

        $htmlResp->assertStatus(200)
            ->assertSee('Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');
    }

    /**
     * TC04-11 (Exception) | TS04-07: GUEST belum login diarahkan ke halaman login atau ditolak.
     */
    public function test_tc04_11_guest_diarahkan_ke_login_dan_role_tanpa_hak_akses_ditolak(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('pimpinan.sla.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard.grafik-tren'))->assertRedirect(route('login'));

        // Warga & Petugas tidak memiliki hak akses endpoint Grafik Tren Analitik
        $this->actingAs($this->warga)->getJson(route('dashboard.grafik-tren'))->assertStatus(403);
        $this->actingAs($this->petugas)->getJson(route('dashboard.grafik-tren'))->assertStatus(403);
    }

    /**
     * TC04-12 (Exception) | TS04-08: Gangguan koneksi database ditangani dengan aman tanpa crash.
     */
    public function test_tc04_12_gangguan_koneksi_database_menampilkan_pesan_kegagalan_aman(): void
    {
        $jsonResp = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'bulanan',
            'simulate_db_error' => 1,
        ]));

        $jsonResp->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.');

        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'simulate_db_error' => 1,
        ]));

        $pageResp->assertStatus(200)
            ->assertSee('Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.')
            ->assertDontSee('SIMULATED_DB_ERROR');
    }

    /**
     * TC04-13 (Normal) | TS04-09: ADM1 dapat melihat grafik tren melalui dashboard sesuai hak akses Admin.
     */
    public function test_tc04_13_admin_dapat_melihat_grafik_tren_melalui_dashboard(): void
    {
        $pageResp = $this->actingAs($this->adm1)->get(route('dashboard'));
        $pageResp->assertStatus(200)
            ->assertSee('Grafik Tren Laporan per Periode')
            ->assertSee('Total Aduan: 4 Laporan');

        $jsonResp = $this->actingAs($this->adm1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'bulanan',
        ]));

        $jsonResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_laporan', 4);
    }

    /**
     * Tambahan: Jenis periode tidak valid ditolak dan tanpa parameter periode menggunakan default bulanan.
     */
    public function test_validasi_jenis_periode_tidak_valid_dan_default_bulanan(): void
    {
        $defaultResp = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren'));
        $defaultResp->assertStatus(200)
            ->assertJsonPath('data.periode', 'bulanan');

        $invalidPeriode = $this->actingAs($this->pim1)->getJson(route('dashboard.grafik-tren', [
            'periode' => 'per_jam',
        ]));
        $invalidPeriode->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}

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
 * Feature Test PBI-36: Indikator KPI Dinas (IFD-37)
 * Mencakup TC06-01 sampai TC06-14 dan Skenario TS06-01 sampai TS06-10.
 * Catatan Bagian 0: TC06-05 dan TC06-10 di-skip (NOT RUN) karena parameter SLA masih [BELUM DIISI].
 */
class Pbi36KpiDinasTest extends TestCase
{
    use RefreshDatabase;

    private const KECAMATAN_BANDUNG = [
        'Andir', 'Antapani', 'Arcamanik', 'Astana Anyar', 'Babakan Ciparay',
        'Bandung Kidul', 'Bandung Kulon', 'Bandung Wetan', 'Batununggal', 'Bojongloa Kaler',
        'Bojongloa Kidul', 'Buahbatu', 'Cibeunying Kaler', 'Cibeunying Kidul', 'Cibiru',
        'Cicendo', 'Cidadap', 'Cinambo', 'Coblong', 'Gedebage',
        'Kiaracondong', 'Lengkong', 'Mandalajati', 'Panyileukan', 'Rancasari',
        'Regol', 'Sukajadi', 'Sukasari', 'Sumur Bandung', 'Ujungberung',
    ];

    private User $pim1;

    private User $adm1;

    private User $warga;

    private User $petugas;

    /** @var array<string, Kelurahan> */
    private array $kelurahanMap = [];

    /** @var array<string, KategoriInfrastruktur> */
    private array $kategoriMap = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->pim1 = User::factory()->create([
            'name' => 'Pimpinan DSDABM PIM1',
            'email' => 'pim1.pbi36@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $this->adm1 = User::factory()->create([
            'name' => 'Admin DSDABM ADM1',
            'email' => 'adm1.pbi36@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->warga = User::factory()->create([
            'name' => 'Warga Pelapor PBI36',
            'email' => 'warga.pbi36@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->petugas = User::factory()->create([
            'name' => 'Petugas Lapangan PBI36',
            'email' => 'petugas.pbi36@test.com',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        foreach (['Jalan', 'Drainase', 'PJU', 'Jembatan'] as $idx => $katNama) {
            $this->kategoriMap[$katNama] = KategoriInfrastruktur::create([
                'nama_kategori' => $katNama,
                'deskripsi' => "Kerusakan {$katNama}",
                'bobot_prioritas' => ($idx % 3) + 1,
            ]);
        }

        // Siapkan 30 kecamatan resmi Kota Bandung di database testing (AC06-09)
        foreach (self::KECAMATAN_BANDUNG as $idx => $nama) {
            $kode = sprintf('32.73.%02d', $idx + 1);
            $kec = Kecamatan::create([
                'kode_kecamatan' => $kode,
                'nama_kecamatan' => $nama,
            ]);

            $this->kelurahanMap[$nama] = Kelurahan::create([
                'kecamatan_id' => $kec->id,
                'kode_kelurahan' => "{$kode}.1001",
                'nama_kelurahan' => "Kelurahan {$nama}",
            ]);
        }

        // Fixtures Laporan PBI-36 (Bagian 6.5):
        // LAP1: INFRA-001, Jalan, Coblong, Menunggu Verifikasi (2026-10-10)
        $this->createLaporan('INFRA-001', 'Jalan', 'Coblong', 'menunggu_verifikasi', '2026-10-10 08:00:00');
        // LAP2: INFRA-002, Drainase, Gedebage, Diproses (2026-11-02 -> PERIODE_VALID)
        $this->createLaporan('INFRA-002', 'Drainase', 'Gedebage', 'diproses', '2026-11-02 09:00:00');
        // LAP3: INFRA-003, PJU, Sukajadi, Selesai (2026-11-03 -> PERIODE_VALID)
        $this->createLaporan('INFRA-003', 'PJU', 'Sukajadi', 'selesai', '2026-11-03 10:00:00');
        // LAP4: INFRA-004, Jembatan, Coblong, Selesai (2026-11-04 -> PERIODE_VALID)
        $this->createLaporan('INFRA-004', 'Jembatan', 'Coblong', 'selesai', '2026-11-04 11:00:00');
    }

    private function createLaporan(
        string $tiket,
        string $kategori,
        string $kecamatan,
        string $status,
        string $createdAt
    ): LaporanKerusakan {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahanMap[$kecamatan]->id,
            'kategori_id' => $this->kategoriMap[$kategori]->id,
            'judul' => "Laporan {$tiket} {$kategori} {$kecamatan}",
            'deskripsi_kondisi' => 'Deskripsi kerusakan uji PBI-36.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/test.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
        ]);

        $lap->timestamps = false;
        $lap->created_at = Carbon::parse($createdAt, config('app.timezone'));
        $lap->updated_at = Carbon::parse('2026-12-20 12:00:00', config('app.timezone'));
        $lap->save();

        return $lap->fresh();
    }

    /**
     * TC06-01 & TC06-14 (Normal) | TS06-01: PIM1 membuka Dashboard Analitik & KPI tanpa filter menampilkan seluruh data.
     */
    public function test_tc06_01_dan_tc06_14_pimpinan_membuka_dashboard_kpi_tanpa_filter(): void
    {
        $response = $this->actingAs($this->pim1)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertSee('Indikator KPI Dinas');
        $response->assertSee('Cakupan: 30 Kecamatan');
        $response->assertSee('Jumlah Laporan Masuk');
        $response->assertSee('Jumlah Laporan Selesai');
        $response->assertSee('Persentase Penyelesaian');
        $response->assertSee('50%');
        // Bagian 0: Kartu SLA menampilkan info bahwa ketentuan SLA belum ditetapkan (tanpa angka)
        $response->assertSee('Ketentuan SLA belum ditetapkan.');
    }

    /**
     * TC06-02, TC06-03, TC06-04 (Normal) | TS06-02, TS06-03:
     * Jumlah masuk = 4, jumlah selesai = 2 (LAP3 & LAP4), persentase penyelesaian = 50%,
     * serta memastikan laporan ditolak masuk ke penyebut & tidak dihitung sebagai selesai (AC06-13).
     */
    public function test_tc06_02_03_04_jumlah_masuk_selesai_dan_persentase_penyelesaian_akurat(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_empty', false)
            ->assertJsonPath('data.jumlah_masuk', 4)
            ->assertJsonPath('data.jumlah_selesai', 2)
            ->assertJsonPath('data.jumlah_menunggu', 1)
            ->assertJsonPath('data.jumlah_diproses', 1)
            ->assertJsonPath('data.jumlah_ditolak', 0)
            ->assertJsonPath('data.persentase_penyelesaian', 50)
            ->assertJsonPath('data.persentase_penyelesaian_label', '50%')
            ->assertJsonPath('data.sla_configured', false)
            ->assertJsonPath('data.sla_persentase', null)
            ->assertJsonPath('data.sla_pesan', 'Ketentuan SLA belum ditetapkan.');

        // Tambah 1 laporan berstatus ditolak -> penyebut jadi 5, pembilang tetap 2 => 40% (AC06-13)
        $this->createLaporan('INFRA-005', 'Jalan', 'Antapani', 'ditolak', '2026-11-05 12:00:00');

        $afterReject = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas'));
        $afterReject->assertStatus(200)
            ->assertJsonPath('data.jumlah_masuk', 5)
            ->assertJsonPath('data.jumlah_selesai', 2)
            ->assertJsonPath('data.jumlah_ditolak', 1)
            ->assertJsonPath('data.persentase_penyelesaian', 40)
            ->assertJsonPath('data.persentase_penyelesaian_label', '40%');
    }

    /**
     * TC06-05 (Normal) | TS06-04: NOT RUN — Parameter SLA pada Bagian 0 masih [BELUM DIISI].
     */
    public function test_tc06_05_indikator_pemenuhan_sla_belum_dapat_dijalankan(): void
    {
        $this->markTestSkipped('NOT RUN (Bagian 0): Parameter ketentuan SLA (batas waktu, prioritas, timestamp awal/akhir, satuan) masih [BELUM DIISI].');
    }

    /**
     * TC06-06 (Normal) | TS06-05: Distribusi 30 kecamatan (Coblong 2, Gedebage 1, Sukajadi 1, lainnya 0).
     */
    public function test_tc06_06_grafik_distribusi_30_kecamatan_konsisten_dengan_jumlah_masuk(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas'));

        $response->assertStatus(200)
            ->assertJsonPath('data.distribusi_kecamatan.total_kecamatan', 30)
            ->assertJsonPath('data.distribusi_kecamatan.total_distribusi', 4)
            ->assertJsonCount(30, 'data.distribusi_kecamatan.labels')
            ->assertJsonCount(30, 'data.distribusi_kecamatan.data');

        $items = collect($response->json('data.distribusi_kecamatan.items'))->keyBy('nama_kecamatan');

        $this->assertSame(2, $items['Coblong']['jumlah_aduan']);
        $this->assertSame(1, $items['Gedebage']['jumlah_aduan']);
        $this->assertSame(1, $items['Sukajadi']['jumlah_aduan']);
        $this->assertSame(0, $items['Antapani']['jumlah_aduan']);

        // Total distribusi kecamatan harus sama persis dengan jumlah laporan masuk
        $this->assertSame(
            $response->json('data.jumlah_masuk'),
            array_sum($response->json('data.distribusi_kecamatan.data'))
        );
    }

    /**
     * TC06-07 (Normal) | TS06-06: Memilih PERIODE_VALID (2026-11-01 s/d 2026-11-10) memperbarui seluruh KPI & distribusi.
     */
    public function test_tc06_07_filter_periode_valid_memperbarui_seluruh_indikator_kpi(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas', [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-10',
        ]));

        // Di rentang 1-10 Nov 2026: LAP2 (diproses), LAP3 (selesai), LAP4 (selesai) -> masuk 3, selesai 2, 66.7%
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jumlah_masuk', 3)
            ->assertJsonPath('data.jumlah_selesai', 2)
            ->assertJsonPath('data.persentase_penyelesaian', 66.7)
            ->assertJsonPath('data.persentase_penyelesaian_label', '66.7%')
            ->assertJsonPath('data.distribusi_kecamatan.total_distribusi', 3);

        $items = collect($response->json('data.distribusi_kecamatan.items'))->keyBy('nama_kecamatan');
        $this->assertSame(1, $items['Coblong']['jumlah_aduan']);
        $this->assertSame(1, $items['Gedebage']['jumlah_aduan']);
        $this->assertSame(1, $items['Sukajadi']['jumlah_aduan']);
    }

    /**
     * TC06-08 (Exception) | TS06-06: PERIODE_KOSONG mencegah pembagian nol & tidak menampilkan angka luar periode.
     */
    public function test_tc06_08_periode_kosong_menampilkan_informasi_tanpa_pembagian_nol(): void
    {
        $jsonResp = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas', [
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-31',
        ]));

        $jsonResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_empty', true)
            ->assertJsonPath('data.jumlah_masuk', 0)
            ->assertJsonPath('data.jumlah_selesai', 0)
            ->assertJsonPath('data.persentase_penyelesaian', null)
            ->assertJsonPath('data.persentase_penyelesaian_label', '-')
            ->assertJsonPath('message', 'Belum terdapat data laporan pada periode yang dipilih.');

        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'kpi_tanggal_mulai' => '2025-01-01',
            'kpi_tanggal_akhir' => '2025-01-31',
        ]));

        $pageResp->assertStatus(200)
            ->assertSee('Belum terdapat data laporan pada periode yang dipilih.');
    }

    /**
     * TC06-09 (Exception) | TS06-06: PERIODE_INVALID (format salah, awal > akhir, tidak berpasangan) ditolak.
     */
    public function test_tc06_09_periode_tidak_valid_ditolak_dengan_pesan_kesalahan(): void
    {
        $reversed = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas', [
            'tanggal_mulai' => '2026-11-15',
            'tanggal_akhir' => '2026-11-01',
        ]));
        $reversed->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');

        $badFormat = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas', [
            'tanggal_mulai' => 'format-salah',
            'tanggal_akhir' => '2026-11-10',
        ]));
        $badFormat->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Format rentang tanggal tidak valid.');

        $unpaired = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas', [
            'tanggal_mulai' => '2026-11-01',
        ]));
        $unpaired->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * TC06-10 (Exception) | TS06-07: NOT RUN — Parameter SLA pada Bagian 0 masih [BELUM DIISI].
     */
    public function test_tc06_10_data_sla_tidak_lengkap_belum_dapat_dijalankan(): void
    {
        $this->markTestSkipped('NOT RUN (Bagian 0): Parameter ketentuan SLA masih [BELUM DIISI] sehingga pengujian data SLA tidak lengkap ditunda.');
    }

    /**
     * TC06-11 (Normal) | TS06-08: Admin DSDABM (ADM1) berhasil mengakses Dashboard Analitik & KPI.
     */
    public function test_tc06_11_admin_dapat_melihat_dashboard_kpi(): void
    {
        $pageResp = $this->actingAs($this->adm1)->get(route('dashboard'));
        $pageResp->assertStatus(200)
            ->assertSee('Indikator KPI Dinas')
            ->assertSee('50%');

        $jsonResp = $this->actingAs($this->adm1)->getJson(route('dashboard.kpi-dinas'));
        $jsonResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jumlah_masuk', 4)
            ->assertJsonPath('data.jumlah_selesai', 2);
    }

    /**
     * TC06-12 (Exception) | TS06-09: GUEST diarahkan ke login & role lain ditolak (403).
     */
    public function test_tc06_12_guest_diarahkan_ke_login_dan_role_tanpa_akses_ditolak(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('pimpinan.sla.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard.kpi-dinas'))->assertRedirect(route('login'));

        $this->actingAs($this->warga)->getJson(route('dashboard.kpi-dinas'))->assertStatus(403);
        $this->actingAs($this->petugas)->getJson(route('dashboard.kpi-dinas'))->assertStatus(403);
    }

    /**
     * TC06-13 (Exception) | TS06-10: Gangguan database ditangani dengan pesan aman tanpa crash.
     */
    public function test_tc06_13_gangguan_database_menampilkan_pesan_kegagalan_aman(): void
    {
        $jsonResp = $this->actingAs($this->pim1)->getJson(route('dashboard.kpi-dinas', [
            'simulate_kpi_db_error' => 1,
        ]));

        $jsonResp->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.');

        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'simulate_kpi_db_error' => 1,
        ]));

        $pageResp->assertStatus(200)
            ->assertSee('Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.')
            ->assertDontSee('SIMULATED_KPI_DB_ERROR');
    }
}

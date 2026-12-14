<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Test Case Suite Khusus PBI-13 (IFD-14): Daftar Aduan + Filter
 * 
 * Sesuai matriks pengujian:
 * - TC01-01: Buka halaman Daftar Aduan (Normal)
 * - TC01-02: Cari laporan berdasarkan nomor tiket (Normal)
 * - TC01-03: Cari laporan kata kunci tidak tersedia (Exception)
 * - TC01-04: Filter status laporan (Normal)
 * - TC01-05: Filter kategori infrastruktur (Normal)
 * - TC01-06: Filter kecamatan (Normal)
 * - TC01-07: Filter periode tanggal laporan (Normal)
 * - TC01-08: Terapkan beberapa filter bersamaan (Normal)
 * - TC01-09: Filter tanpa hasil (Exception)
 * - TC01-10: Buka halaman tanpa filter (Normal)
 * - TC01-11: Akses langsung tanpa login Guest (Exception)
 * - TC01-12: Gangguan koneksi database (Exception)
 */
class Pbi13DaftarAduanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $warga;
    protected Kecamatan $kecamatanCoblong;
    protected Kecamatan $kecamatanGedebage;
    protected KategoriInfrastruktur $kategoriJalan;
    protected KategoriInfrastruktur $kategoriDrainase;
    protected LaporanKerusakan $lap1;
    protected LaporanKerusakan $lap2;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Aktor Pengujian
        $this->admin = User::factory()->create([
            'name' => 'Admin DSDABM Tester',
            'email' => 'admin.dsdabm@bandung.go.id',
            'role' => 'admin',
        ]);

        $this->warga = User::factory()->create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.pelapor@bandung.go.id',
            'role' => 'warga',
        ]);

        // 2. Setup Master Wilayah
        $this->kecamatanCoblong = Kecamatan::create([
            'kode_kecamatan' => '32.73.01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $this->kecamatanGedebage = Kecamatan::create([
            'kode_kecamatan' => '32.73.02',
            'nama_kecamatan' => 'Gedebage',
        ]);

        $kelurahanCoblong = Kelurahan::create([
            'kecamatan_id' => $this->kecamatanCoblong->id,
            'kode_kelurahan' => '32.73.01.1001',
            'nama_kelurahan' => 'Dago',
        ]);

        $kelurahanGedebage = Kelurahan::create([
            'kecamatan_id' => $this->kecamatanGedebage->id,
            'kode_kelurahan' => '32.73.02.1001',
            'nama_kelurahan' => 'Cisaranten Kidul',
        ]);

        // 3. Setup Master Kategori
        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Kerusakan jalan berlubang atau retak',
            'bobot_prioritas' => 2,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase',
            'deskripsi' => 'Saluran drainase tersumbat atau meluap',
            'bobot_prioritas' => 1,
        ]);

        // 4. Setup Data Aduan (INFRA-001 & INFRA-002)
        // LAP1: Jalan, Coblong, Menunggu Verifikasi (dibuat 2 hari lalu)
        $this->lap1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-001',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $kelurahanCoblong->id,
            'kategori_id' => $this->kategoriJalan->id,
            'judul' => 'Lubang Jalan Dago Atas',
            'deskripsi_kondisi' => 'Aspal berlubang cukup parah di depan minimarket.',
            'latitude' => -6.8850,
            'longitude' => 107.6150,
            'foto_bukti_sebelum' => 'laporan/sebelum/test1.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);
        $this->lap1->timestamps = false;
        $this->lap1->created_at = Carbon::now()->subDays(2);
        $this->lap1->save();

        // LAP2: Drainase, Gedebage, Diproses (dibuat 5 hari lalu)
        $this->lap2 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-002',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $kelurahanGedebage->id,
            'kategori_id' => $this->kategoriDrainase->id,
            'judul' => 'Saluran Drainase Meluap',
            'deskripsi_kondisi' => 'Drainase tersumbat endapan lumpur.',
            'latitude' => -6.9500,
            'longitude' => 107.6800,
            'foto_bukti_sebelum' => 'laporan/sebelum/test2.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);
        $this->lap2->timestamps = false;
        $this->lap2->created_at = Carbon::now()->subDays(5);
        $this->lap2->save();
    }

    /**
     * Memastikan hasil filter pada tabel daftar aduan (terisolasi dari dropdown notifikasi navbar).
     *
     * @param  string[]  $expectedTickets
     */
    private function assertFilteredTickets(\Illuminate\Testing\TestResponse $response, array $expectedTickets): void
    {
        $actualTickets = $response->viewData('laporanList')->pluck('nomor_tiket')->values()->all();
        $this->assertSame($expectedTickets, $actualTickets);

        $html = $response->getContent();
        if (empty($expectedTickets)) {
            $this->assertStringNotContainsString('<tbody', $html);

            return;
        }

        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $html, $matches);
        $tbody = $matches[1] ?? '';
        foreach ($expectedTickets as $ticket) {
            $this->assertStringContainsString($ticket, $tbody);
        }
        foreach (array_diff(['INFRA-001', 'INFRA-002'], $expectedTickets) as $excluded) {
            $this->assertStringNotContainsString($excluded, $tbody);
        }
    }

    /**
     * TC01-01: ADM1 telah login -> Buka halaman Daftar Aduan -> Menampilkan daftar laporan yang tersedia.
     */
    public function test_tc01_01_admin_telah_login_dapat_melihat_daftar_laporan(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index'));

        $response->assertStatus(200);
        $response->assertSee('Daftar Aduan Kerusakan Infrastruktur');
        $this->assertFilteredTickets($response, ['INFRA-001', 'INFRA-002']);
    }

    /**
     * TC01-02: Cari laporan berdasarkan nomor tiket -> KEY_VALID: INFRA-001 -> Menampilkan laporan yang sesuai.
     */
    public function test_tc01_02_cari_laporan_berdasarkan_nomor_tiket(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'search' => 'INFRA-001',
        ]));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001']);
    }

    /**
     * TC01-03: Cari laporan menggunakan kata kunci yang tidak tersedia -> KEY_INVALID -> Pesan tidak ditemukan.
     */
    public function test_tc01_03_cari_laporan_menggunakan_kata_kunci_tidak_tersedia(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'search' => 'KEY_INVALID_TIDAK_TERSEDIA_999',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Data laporan tidak ditemukan');
        $this->assertFilteredTickets($response, []);
    }

    /**
     * TC01-04: Pilih filter berdasarkan status laporan -> FILTER_STATUS -> Hanya status Menunggu Verifikasi.
     */
    public function test_tc01_04_pilih_filter_berdasarkan_status_laporan(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'status' => 'menunggu_verifikasi',
        ]));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001']);
    }

    /**
     * TC01-05: Pilih filter berdasarkan kategori infrastruktur -> FILTER_KATEGORI: Jalan -> Hanya kategori Jalan.
     */
    public function test_tc01_05_pilih_filter_berdasarkan_kategori_infrastruktur(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'kategori_id' => $this->kategoriJalan->id,
        ]));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001']);
    }

    /**
     * TC01-06: Pilih filter berdasarkan kecamatan -> FILTER_KECAMATAN: Coblong -> Hanya Kecamatan Coblong.
     */
    public function test_tc01_06_pilih_filter_berdasarkan_kecamatan(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'kecamatan_id' => $this->kecamatanCoblong->id,
        ]));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001']);
    }

    /**
     * TC01-07: Pilih periode tanggal laporan -> FILTER_TANGGAL -> Laporan pada rentang tanggal tersebut.
     */
    public function test_tc01_07_pilih_periode_tanggal_laporan(): void
    {
        $mulai = Carbon::now()->subDays(3)->format('Y-m-d');
        $akhir = Carbon::now()->format('Y-m-d');

        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'tanggal_mulai' => $mulai,
            'tanggal_akhir' => $akhir,
        ]));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001']);
    }

    /**
     * TC01-08: Terapkan beberapa filter secara bersamaan -> Status Menunggu Verifikasi + Kecamatan Coblong.
     */
    public function test_tc01_08_terapkan_beberapa_filter_secara_bersamaan(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'status' => 'menunggu_verifikasi',
            'kecamatan_id' => $this->kecamatanCoblong->id,
        ]));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001']);
    }

    /**
     * TC01-09: Terapkan filter yang tidak memiliki hasil -> FILTER_KOSONG -> Pesan tidak ditemukan.
     */
    public function test_tc01_09_terapkan_filter_yang_tidak_memiliki_hasil(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index', [
            'status' => 'ditolak',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Data laporan tidak ditemukan');
        $this->assertFilteredTickets($response, []);
    }

    /**
     * TC01-10: Buka halaman tanpa menggunakan filter atau kata kunci -> Menampilkan seluruh laporan yang tersedia.
     */
    public function test_tc01_10_buka_halaman_tanpa_menggunakan_filter_atau_kata_kunci(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index'));

        $response->assertStatus(200);
        $this->assertFilteredTickets($response, ['INFRA-001', 'INFRA-002']);
    }

    /**
     * TC01-11: GUEST belum login -> Akses halaman Daftar Aduan -> Mengarahkan ke halaman login atau menolak akses.
     */
    public function test_tc01_11_guest_belum_login_akses_halaman_daftar_aduan_diarahkan_login(): void
    {
        $response = $this->get(route('admin.verifikasi.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * TC01-12: ADM1 login; database tidak tersedia -> Gangguan database -> Pesan kegagalan tanpa data tidak valid.
     */
    public function test_tc01_12_admin_login_database_gangguan_menampilkan_pesan_kegagalan(): void
    {
        // Mocking LaporanService untuk mensimulasikan kegagalan koneksi database
        $mockLaporanService = Mockery::mock(LaporanService::class);
        $mockLaporanService->shouldReceive('getPaginatedLaporanAdmin')
            ->andThrow(new QueryException('sqlite', 'SELECT * FROM laporan_kerusakan', [], new \Exception('Database connection lost')));

        $this->app->instance(LaporanService::class, $mockLaporanService);

        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.index'));

        $response->assertStatus(200);
        $response->assertSee('Kegagalan pemuatan data');
        $response->assertSee('Data laporan tidak ditemukan');
        $this->assertFilteredTickets($response, []);
    }
}

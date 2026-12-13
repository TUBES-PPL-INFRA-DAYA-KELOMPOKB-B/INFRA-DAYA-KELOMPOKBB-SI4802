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
 * Feature Test PBI-35: Tabel Ranking Kecamatan (IFD-36)
 * Mencakup TC05-01 sampai TC05-13 dan Skenario TS05-01 sampai TS05-10
 * dengan cakupan 30 kecamatan Kota Bandung pada database testing terisolasi.
 */
class Pbi35RankingKecamatanTest extends TestCase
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

    private KategoriInfrastruktur $kategoriJalan;

    private KategoriInfrastruktur $kategoriDrainase;

    /** @var array<string, Kelurahan> */
    private array $kelurahanByKecamatan = [];

    private Kelurahan $kelurahanCoblongKedua;

    private int $ticketCounter = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pim1 = User::factory()->create([
            'name' => 'Pimpinan DSDABM PIM1',
            'email' => 'pim1.pbi35@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $this->adm1 = User::factory()->create([
            'name' => 'Admin DSDABM ADM1',
            'email' => 'adm1.pbi35@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->warga = User::factory()->create([
            'name' => 'Warga Pelapor PBI35',
            'email' => 'warga.pbi35@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->petugas = User::factory()->create([
            'name' => 'Petugas Lapangan PBI35',
            'email' => 'petugas.pbi35@test.com',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Kerusakan jalan',
            'bobot_prioritas' => 3,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase',
            'deskripsi' => 'Kerusakan drainase',
            'bobot_prioritas' => 2,
        ]);

        // Siapkan 30 kecamatan resmi Kota Bandung di database testing (AC05-09)
        foreach (self::KECAMATAN_BANDUNG as $idx => $nama) {
            $kode = sprintf('32.73.%02d', $idx + 1);
            $kec = Kecamatan::create([
                'kode_kecamatan' => $kode,
                'nama_kecamatan' => $nama,
            ]);

            $this->kelurahanByKecamatan[$nama] = Kelurahan::create([
                'kecamatan_id' => $kec->id,
                'kode_kelurahan' => "{$kode}.1001",
                'nama_kelurahan' => "Kelurahan {$nama} 1",
            ]);

            if ($nama === 'Coblong') {
                $this->kelurahanCoblongKedua = Kelurahan::create([
                    'kecamatan_id' => $kec->id,
                    'kode_kelurahan' => "{$kode}.1002",
                    'nama_kelurahan' => 'Kelurahan Coblong 2',
                ]);
            }
        }

        // Fixtures Laporan PBI-35:
        // KEC1: Coblong = 5 laporan (4 di Okt 2026 lintas 2 kelurahan & lintas status, 1 di Nov 2026)
        $this->createLaporan('Coblong', '2026-10-05 08:00:00', 'menunggu_verifikasi', $this->kelurahanByKecamatan['Coblong']);
        $this->createLaporan('Coblong', '2026-10-06 09:00:00', 'diproses', $this->kelurahanCoblongKedua);
        $this->createLaporan('Coblong', '2026-10-07 10:00:00', 'selesai', $this->kelurahanByKecamatan['Coblong']);
        $this->createLaporan('Coblong', '2026-10-08 11:00:00', 'ditolak', $this->kelurahanCoblongKedua);
        $this->createLaporan('Coblong', '2026-11-02 09:30:00', 'menunggu_verifikasi', $this->kelurahanByKecamatan['Coblong']);

        // KEC2: Gedebage = 3 laporan (semua pada 1-10 Nov 2026 -> PERIODE_VALID)
        $this->createLaporan('Gedebage', '2026-11-03 08:15:00', 'diproses');
        $this->createLaporan('Gedebage', '2026-11-05 13:00:00', 'selesai');
        $this->createLaporan('Gedebage', '2026-11-07 15:45:00', 'menunggu_verifikasi');

        // KEC3: Sukajadi = 2 laporan (semua pada 1-10 Nov 2026 -> PERIODE_VALID)
        $this->createLaporan('Sukajadi', '2026-11-04 10:00:00', 'selesai');
        $this->createLaporan('Sukajadi', '2026-11-06 14:20:00', 'diproses');

        // KEC4: Antapani = 0 laporan (bersama 26 kecamatan lainnya)
    }

    private function createLaporan(
        string $namaKecamatan,
        string $createdAt,
        string $status = 'menunggu_verifikasi',
        ?Kelurahan $kelurahan = null
    ): LaporanKerusakan {
        $tiket = sprintf('INFRA-35-%04d', $this->ticketCounter++);
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => ($kelurahan ?? $this->kelurahanByKecamatan[$namaKecamatan])->id,
            'kategori_id' => $this->ticketCounter % 2 === 0 ? $this->kategoriJalan->id : $this->kategoriDrainase->id,
            'judul' => "Laporan Uji {$namaKecamatan} {$tiket}",
            'deskripsi_kondisi' => 'Deskripsi kerusakan untuk pengujian PBI-35.',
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
     * TC05-01 (Normal) | TS05-01: PIM1 membuka Dashboard Analitik dan melihat Tabel Ranking Kecamatan.
     */
    public function test_tc05_01_pimpinan_membuka_dashboard_dan_melihat_tabel_ranking_kecamatan(): void
    {
        $response = $this->actingAs($this->pim1)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertSee('Tabel Ranking Kecamatan');
        $response->assertSee('Cakupan: 30 Kecamatan');
        $response->assertSee('Total Aduan: 10 Laporan');
        $response->assertSee('Coblong');
        $response->assertSee('Gedebage');
        $response->assertSee('Sukajadi');
        $response->assertSee('Antapani');
    }

    /**
     * TC05-02 & TC05-03 (Normal) | TS05-02: Pengelompokan KEC1, KEC2, KEC3 & jumlah 5 laporan untuk Coblong.
     */
    public function test_tc05_02_dan_tc05_03_pengelompokan_kecamatan_dan_jumlah_laporan_akurat(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_kecamatan', 30)
            ->assertJsonPath('data.total_laporan', 10)
            ->assertJsonCount(30, 'data.items');

        $items = collect($response->json('data.items'))->keyBy('nama_kecamatan');

        $this->assertSame(5, $items['Coblong']['jumlah_aduan']);
        $this->assertSame(3, $items['Gedebage']['jumlah_aduan']);
        $this->assertSame(2, $items['Sukajadi']['jumlah_aduan']);
    }

    /**
     * TC05-04 & TC05-05 (Normal) | TS05-03: Urutan ranking Coblong, Gedebage, Sukajadi dan nomor ranking 1, 2, 3.
     */
    public function test_tc05_04_dan_tc05_05_urutan_ranking_dan_penomoran_peringkat(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan'));

        $response->assertStatus(200);
        $items = $response->json('data.items');

        $this->assertSame(1, $items[0]['ranking']);
        $this->assertSame('Coblong', $items[0]['nama_kecamatan']);
        $this->assertSame(5, $items[0]['jumlah_aduan']);

        $this->assertSame(2, $items[1]['ranking']);
        $this->assertSame('Gedebage', $items[1]['nama_kecamatan']);
        $this->assertSame(3, $items[1]['jumlah_aduan']);

        $this->assertSame(3, $items[2]['ranking']);
        $this->assertSame('Sukajadi', $items[2]['nama_kecamatan']);
        $this->assertSame(2, $items[2]['jumlah_aduan']);

        // Pastikan seluruh 30 nomor ranking berurutan 1..30
        $this->assertSame(range(1, 30), array_column($items, 'ranking'));
    }

    /**
     * TC05-06 (Normal) | TS05-04: Kecamatan tanpa laporan (KEC4 Antapani) tetap tampil dengan jumlah 0.
     */
    public function test_tc05_06_kecamatan_tanpa_laporan_tetap_tampil_dengan_jumlah_nol(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan'));

        $response->assertStatus(200)
            ->assertJsonCount(30, 'data.items');

        $items = collect($response->json('data.items'))->keyBy('nama_kecamatan');

        $this->assertTrue($items->has('Antapani'));
        $this->assertSame(0, $items['Antapani']['jumlah_aduan']);
        // 27 kecamatan bernilai 0 diurutkan A-Z: Andir (#4), Antapani (#5)
        $this->assertSame(5, $items['Antapani']['ranking']);
    }

    /**
     * TC05-07 (Normal) | TS05-05: Memilih PERIODE_VALID (2026-11-01 s/d 2026-11-10) memperbarui jumlah & urutan ranking.
     */
    public function test_tc05_07_filter_periode_valid_memperbarui_jumlah_dan_urutan_ranking(): void
    {
        $response = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan', [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-10',
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_kecamatan', 30)
            ->assertJsonPath('data.total_laporan', 6)
            ->assertJsonCount(30, 'data.items');

        $items = $response->json('data.items');

        // Di rentang 1-10 Nov 2026: Gedebage (3) naik jadi #1, Sukajadi (2) jadi #2, Coblong (1) turun jadi #3
        $this->assertSame(['Gedebage', 'Sukajadi', 'Coblong'], [
            $items[0]['nama_kecamatan'],
            $items[1]['nama_kecamatan'],
            $items[2]['nama_kecamatan'],
        ]);
        $this->assertSame([3, 2, 1], [
            $items[0]['jumlah_aduan'],
            $items[1]['jumlah_aduan'],
            $items[2]['jumlah_aduan'],
        ]);
        // Kecamatan tanpa aduan tetap 0 dan ikut tampil (total 30 kecamatan)
        $byName = collect($items)->keyBy('nama_kecamatan');
        $this->assertSame(0, $byName['Antapani']['jumlah_aduan']);
    }

    /**
     * TC05-08 (Exception) | TS05-06: Memilih PERIODE_KOSONG menampilkan informasi data ranking belum tersedia.
     */
    public function test_tc05_08_periode_kosong_menampilkan_informasi_data_ranking_belum_tersedia(): void
    {
        $jsonResp = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan', [
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-31',
        ]));

        $jsonResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_empty', true)
            ->assertJsonPath('data.total_laporan', 0)
            ->assertJsonCount(0, 'data.items')
            ->assertJsonPath('message', 'Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.');

        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'ranking_tanggal_mulai' => '2025-01-01',
            'ranking_tanggal_akhir' => '2025-01-31',
        ]));

        $pageResp->assertStatus(200)
            ->assertSee('Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.');
    }

    /**
     * TC05-09 (Exception) | TS05-06: PERIODE_INVALID (awal > akhir, format salah, & tanggal tidak berpasangan).
     */
    public function test_tc05_09_periode_tidak_valid_ditolak_dengan_pesan_kesalahan(): void
    {
        // 1. Tanggal awal > tanggal akhir
        $reversed = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan', [
            'tanggal_mulai' => '2026-11-15',
            'tanggal_akhir' => '2026-11-01',
        ]));
        $reversed->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');

        // 2. Format tanggal tidak valid
        $badFormat = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan', [
            'tanggal_mulai' => 'bukan-tanggal',
            'tanggal_akhir' => '2026-11-10',
        ]));
        $badFormat->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Format rentang tanggal tidak valid.');

        // 3. Hanya mengisi salah satu tanggal (harus berpasangan)
        $unpaired = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan', [
            'tanggal_mulai' => '2026-11-01',
        ]));
        $unpaired->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Rentang tanggal tidak valid. Tanggal awal dan tanggal akhir harus diisi secara berpasangan.');

        // 4. SSR halaman dashboard menampilkan pesan error tanpa crash
        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'ranking_tanggal_mulai' => '2026-11-15',
            'ranking_tanggal_akhir' => '2026-11-01',
        ]));
        $pageResp->assertStatus(200)
            ->assertSee('Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');
    }

    /**
     * TC05-10 (Normal) | TS05-07: Menangani beberapa kecamatan dengan jumlah laporan sama secara konsisten (A-Z).
     */
    public function test_tc05_10_ranking_konsisten_ketika_dua_kecamatan_memiliki_jumlah_sama(): void
    {
        // Tambahkan 3 laporan di Buahbatu -> Buahbatu (3) seri dengan Gedebage (3)
        $this->createLaporan('Buahbatu', '2026-11-02 08:00:00');
        $this->createLaporan('Buahbatu', '2026-11-03 08:00:00');
        $this->createLaporan('Buahbatu', '2026-11-04 08:00:00');

        $firstCall = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan'))->json('data.items');
        $secondCall = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan'))->json('data.items');

        // Konsisten di setiap pemanggilan
        $this->assertSame($firstCall, $secondCall);

        // #1 Coblong (5), #2 Buahbatu (3), #3 Gedebage (3) [Buahbatu < Gedebage A-Z], #4 Sukajadi (2)
        $this->assertSame('Coblong', $firstCall[0]['nama_kecamatan']);
        $this->assertSame(1, $firstCall[0]['ranking']);

        $this->assertSame('Buahbatu', $firstCall[1]['nama_kecamatan']);
        $this->assertSame(2, $firstCall[1]['ranking']);
        $this->assertSame(3, $firstCall[1]['jumlah_aduan']);

        $this->assertSame('Gedebage', $firstCall[2]['nama_kecamatan']);
        $this->assertSame(3, $firstCall[2]['ranking']);
        $this->assertSame(3, $firstCall[2]['jumlah_aduan']);

        $this->assertSame('Sukajadi', $firstCall[3]['nama_kecamatan']);
        $this->assertSame(4, $firstCall[3]['ranking']);
    }

    /**
     * TC05-11 (Exception) | TS05-08: GUEST diarahkan ke login & role tanpa hak akses ditolak (403).
     */
    public function test_tc05_11_guest_diarahkan_ke_login_dan_role_lain_ditolak(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('pimpinan.sla.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard.ranking-kecamatan'))->assertRedirect(route('login'));

        $this->actingAs($this->warga)->getJson(route('dashboard.ranking-kecamatan'))->assertStatus(403);
        $this->actingAs($this->petugas)->getJson(route('dashboard.ranking-kecamatan'))->assertStatus(403);
    }

    /**
     * TC05-12 (Exception) | TS05-09: Simulasi gangguan database menampilkan pesan kegagalan aman tanpa crash.
     */
    public function test_tc05_12_gangguan_database_menampilkan_pesan_kegagalan_aman(): void
    {
        $jsonResp = $this->actingAs($this->pim1)->getJson(route('dashboard.ranking-kecamatan', [
            'simulate_ranking_db_error' => 1,
        ]));

        $jsonResp->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.');

        $pageResp = $this->actingAs($this->pim1)->get(route('dashboard', [
            'simulate_ranking_db_error' => 1,
        ]));

        $pageResp->assertStatus(200)
            ->assertSee('Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.')
            ->assertDontSee('SIMULATED_RANKING_DB_ERROR');
    }

    /**
     * TC05-13 (Normal) | TS05-10: Admin DSDABM (ADM1) berhasil melihat tabel ranking kecamatan melalui dashboard.
     */
    public function test_tc05_13_admin_dapat_melihat_tabel_ranking_kecamatan(): void
    {
        $pageResp = $this->actingAs($this->adm1)->get(route('dashboard'));
        $pageResp->assertStatus(200)
            ->assertSee('Tabel Ranking Kecamatan')
            ->assertSee('Cakupan: 30 Kecamatan')
            ->assertSee('Coblong');

        $jsonResp = $this->actingAs($this->adm1)->getJson(route('dashboard.ranking-kecamatan'));
        $jsonResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_kecamatan', 30)
            ->assertJsonPath('data.total_laporan', 10);
    }
}

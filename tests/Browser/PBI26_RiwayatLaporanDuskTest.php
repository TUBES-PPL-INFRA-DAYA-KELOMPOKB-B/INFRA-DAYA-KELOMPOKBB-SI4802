<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Laravel Dusk PBI-26: Riwayat Laporan Warga
 * Mencakup TC05-01 s/d TC05-05 serta skenario TS05-01 dan TS05-02.
 */
class PBI26_RiwayatLaporanDuskTest extends DuskTestCase
{
    private array $createdUserIds = [];
    private array $createdLaporanIds = [];
    private ?Kecamatan $kecamatan = null;
    private ?Kelurahan $kelurahan = null;
    private ?KategoriInfrastruktur $kategori = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => '327398',
            'nama_kecamatan' => 'Andir Test',
        ]);

        $this->kelurahan = Kelurahan::where('kecamatan_id', $this->kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $this->kecamatan->id,
            'kode_kelurahan' => '32739801',
            'nama_kelurahan' => 'Campaka Test',
        ]);

        $this->kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Drainase kota',
            'bobot_prioritas' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        if (! empty($this->createdLaporanIds)) {
            LaporanKerusakan::whereIn('id', $this->createdLaporanIds)->delete();
        }
        if (! empty($this->createdUserIds)) {
            User::whereIn('id', $this->createdUserIds)->delete();
        }

        parent::tearDown();
    }

    private function createTestActorsAndReports(): array
    {
        $suffix = uniqid();
        $w1 = User::factory()->create([
            'name' => "Warga W1 PBI26 {$suffix}",
            'email' => "w1.pbi26.{$suffix}@gmail.com",
            'role' => 'warga',
            'is_active' => true,
        ]);
        $w2 = User::factory()->create([
            'name' => "Warga W2 PBI26 {$suffix}",
            'email' => "w2.pbi26.{$suffix}@gmail.com",
            'role' => 'warga',
            'is_active' => true,
        ]);
        $w3 = User::factory()->create([
            'name' => "Warga W3 Kosong {$suffix}",
            'email' => "w3.pbi26.{$suffix}@gmail.com",
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->createdUserIds = array_merge($this->createdUserIds, [$w1->id, $w2->id, $w3->id]);

        $lp01 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-LP01-' . strtoupper(uniqid()),
            'warga_id' => $w1->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => "Drainase LP-01 {$suffix}",
            'deskripsi_kondisi' => 'Laporan LP-01 diproses.',
            'latitude' => -6.910,
            'longitude' => 107.590,
            'foto_bukti_sebelum' => 'laporan/lp01.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
            'created_at' => now()->subHours(4),
        ]);

        $lp02 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-LP02-' . strtoupper(uniqid()),
            'warga_id' => $w1->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => "Trotoar LP-02 {$suffix}",
            'deskripsi_kondisi' => 'Laporan LP-02 selesai.',
            'latitude' => -6.911,
            'longitude' => 107.591,
            'foto_bukti_sebelum' => 'laporan/lp02.jpg',
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'selesai_at' => now()->subHour(),
            'created_at' => now()->subHour(),
        ]);

        $lp03 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-LP03-' . strtoupper(uniqid()),
            'warga_id' => $w2->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => "Laporan Rahasia W2 LP-03 {$suffix}",
            'deskripsi_kondisi' => 'Laporan LP-03 milik W2.',
            'latitude' => -6.912,
            'longitude' => 107.592,
            'foto_bukti_sebelum' => 'laporan/lp03.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'rendah',
            'created_at' => now(),
        ]);

        $this->createdLaporanIds = array_merge($this->createdLaporanIds, [$lp01->id, $lp02->id, $lp03->id]);

        return compact('w1', 'w2', 'w3', 'lp01', 'lp02', 'lp03');
    }

    /**
     * TC05-01: W1 login -> buka Riwayat Laporan Saya -> tampil LP-01 & LP-02, LP-03 milik W2 tidak tampil,
     * dan dapat membuka detail laporan menuju linimasa PBI-25.
     */
    public function test_tc05_01_riwayat_milik_w1_dan_navigasi_detail_linimasa(): void
    {
        $data = $this->createTestActorsAndReports();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['w1'])
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@riwayat-laporan-list')
                ->assertSee('Riwayat Laporan Saya')
                ->assertSee($data['lp01']->nomor_tiket)
                ->assertSee($data['lp02']->nomor_tiket)
                ->assertDontSee($data['lp03']->nomor_tiket)
                ->assertSeeInOrder([$data['lp02']->nomor_tiket, $data['lp01']->nomor_tiket])
                ->click("@riwayat-detail-link-{$data['lp02']->id}")
                ->waitFor('@timeline-status-card')
                ->assertSee('Linimasa Status Penanganan');
        });
    }

    /**
     * TC05-02 & TS05-01: W1 memilih filter status Selesai -> hanya LP-02 tampil;
     * mengosongkan filter (Semua) -> LP-01 dan LP-02 tampil kembali.
     */
    public function test_tc05_02_filter_status_selesai_dan_semua(): void
    {
        $data = $this->createTestActorsAndReports();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['w1'])
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@riwayat-filter-tabs')
                ->click('@filter-status-selesai')
                ->waitForLocation('/warga/laporan-saya')
                ->assertSee($data['lp02']->nomor_tiket)
                ->assertDontSee($data['lp01']->nomor_tiket)
                ->click('@filter-status-semua')
                ->waitFor('@riwayat-laporan-list')
                ->assertSee($data['lp01']->nomor_tiket)
                ->assertSee($data['lp02']->nomor_tiket);
        });
    }

    /**
     * TC05-03 & TS05-01: W3 (0 laporan) -> tampil pesan belum memiliki riwayat + tombol Buat Laporan Baru;
     * serta W1 dengan filter kosong (Ditolak) -> tampil empty state filter.
     */
    public function test_tc05_03_empty_state_w3_dan_empty_state_filter(): void
    {
        $data = $this->createTestActorsAndReports();

        $this->browse(function (Browser $browser) use ($data) {
            // W3: 0 laporan
            $browser->loginAs($data['w3'])
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@empty-riwayat-state')
                ->assertSee('Anda belum memiliki riwayat laporan')
                ->assertSee('Buat Laporan Baru')
                ->assertVisible('@btn-empty-buat-laporan');

            // W1: filter ditolak kosong
            $browser->loginAs($data['w1'])
                ->visit(route('warga.laporan.saya'))
                ->click('@filter-status-ditolak')
                ->waitFor('@empty-filter-state')
                ->assertSee('Tidak ada laporan berstatus Ditolak')
                ->assertVisible('@btn-reset-filter');
        });
    }

    /**
     * TC05-04 & TS05-02: W1 mencoba mengakses detail riwayat pribadi milik W2 (LP-03) -> ditolak 403 Forbidden.
     */
    public function test_tc05_04_isolasi_akses_detail_laporan_warga_lain_403(): void
    {
        $data = $this->createTestActorsAndReports();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['w1'])
                ->visit(route('warga.laporan.show', $data['lp03']->id))
                ->assertSee('403')
                ->assertDontSee($data['lp03']->judul);
        });
    }

    /**
     * TC05-05 & TS05-02: Pengguna belum login mengakses halaman Riwayat Laporan -> diarahkan ke halaman Login.
     */
    public function test_tc05_05_pengguna_belum_login_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit(route('warga.laporan.saya'))
                ->waitForLocation('/login')
                ->assertPathIs('/login')
                ->assertSee('Masuk');
        });
    }
}

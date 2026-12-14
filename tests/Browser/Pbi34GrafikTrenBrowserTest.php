<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi34TrendData;
use Tests\DuskTestCase;

/**
 * Laravel Dusk Browser Test (E2E) PBI-34: Grafik Tren per Periode (IFD-35)
 * Mencakup TC04-01 s/d TC04-13 dan seluruh 19 skenario interaksi UI.
 */
class Pbi34GrafikTrenBrowserTest extends DuskTestCase
{
    use SeedsPbi34TrendData;

    /**
     * TC04-01 (Normal) | TS04-01: Pimpinan membuka Dashboard Analitik & melihat grafik tren laporan.
     */
    public function test_tc04_01_pimpinan_membuka_dashboard_analitik_dan_melihat_grafik_tren(): void
    {
        $countBefore = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->assertSee('Grafik Tren Laporan per Periode')
                ->assertPresent('@canvas-grafik-tren')
                ->assertPresent('@filter-jenis-periode')
                ->assertPresent('@filter-tanggal-mulai')
                ->assertPresent('@filter-tanggal-akhir')
                ->assertSeeIn('@tren-periode-label', 'Periode: Bulanan');
        });

        // AC04-15: Read-only check
        $this->assertSame($countBefore, LaporanKerusakan::count());
    }

    /**
     * TC04-02 (Normal) | TS04-02: Memilih periode harian dengan rentang PERIODE_HARIAN (1-5 Nov 2026).
     */
    public function test_tc04_02_memilih_periode_harian_dan_verifikasi_pengelompokan_tanggal(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-05';",
                ]);

            $browser->select('@filter-jenis-periode', 'harian')
                ->waitForTextIn('@tren-periode-label', 'Periode: Harian')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '1 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '2 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '3 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '5 November 2026:');
        });
    }

    /**
     * TC04-03 (Normal) | TS04-02: Memilih periode mingguan (PERIODE_MINGGUAN).
     */
    public function test_tc04_03_memilih_periode_mingguan_dan_verifikasi_pengelompokan_minggu(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-07';",
                ]);

            $browser->select('@filter-jenis-periode', 'mingguan')
                ->waitForTextIn('@tren-periode-label', 'Periode: Mingguan')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', 'Minggu ke-1 (November 2026):')
                ->assertSeeIn('@tren-rincian-periode', '4 laporan');
        });
    }

    /**
     * TC04-04 (Normal) | TS04-02: Memilih periode bulanan (PERIODE_BULANAN).
     */
    public function test_tc04_04_memilih_periode_bulanan_dan_verifikasi_pengelompokan_bulan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-05';",
                ]);

            $browser->select('@filter-jenis-periode', 'bulanan')
                ->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-periode-label', 'Periode: Bulanan')
                ->assertSeeIn('@tren-rincian-periode', 'November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '4 laporan');
        });
    }

    /**
     * TC04-05 (Normal) | TS04-02: Memilih periode tahunan (PERIODE_TAHUNAN).
     */
    public function test_tc04_05_memilih_periode_tahunan_dan_verifikasi_pengelompokan_tahun(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-05';",
                ]);

            $browser->select('@filter-jenis-periode', 'tahunan')
                ->waitForTextIn('@tren-periode-label', 'Periode: Tahunan')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '2026:')
                ->assertSeeIn('@tren-rincian-periode', '4 laporan');
        });
    }

    /**
     * TC04-06 & TC04-07 (Normal) | TS04-03 & TS04-04: Filter rentang tanggal & verifikasi jumlah laporan.
     */
    public function test_tc04_06_dan_tc04_07_filter_rentang_tanggal_dan_jumlah_laporan_akurat(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-03';",
                ]);

            $browser->select('@filter-jenis-periode', 'harian')
                ->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-total-aduan', 'Total Aduan: 3 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '1 November 2026:')
                ->assertSeeIn('@tren-rincian-periode', '3 November 2026:')
                ->assertDontSeeIn('@tren-rincian-periode', '5 November 2026:');

            // Perluas rentang menjadi 1-5 November 2026 -> total 4 laporan (LAP1..LAP4)
            $browser->script([
                "document.getElementById('tren_tanggal_akhir').value = '2026-11-05';",
            ]);
            $browser->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-total-aduan', 'Total Aduan: 4 Laporan')
                ->assertSeeIn('@tren-rincian-periode', '5 November 2026:');
        });
    }

    /**
     * TC04-08 (Normal) | TS04-05: Mengubah jenis periode dari harian ke bulanan secara dinamis tanpa reload manual.
     */
    public function test_tc04_08_mengubah_jenis_periode_harian_menjadi_bulanan_dinamis(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', [
                    'periode' => 'harian',
                    'tanggal_mulai' => '2026-11-01',
                    'tanggal_akhir' => '2026-11-05',
                ]))
                ->waitFor('@grafik-tren-section')
                ->assertSeeIn('@tren-periode-label', 'Periode: Harian')
                ->script('window.__pbi34NoReloadMarker = true;');

            $browser->select('@filter-jenis-periode', 'bulanan')
                ->waitForTextIn('@tren-periode-label', 'Periode: Bulanan')
                ->assertSeeIn('@tren-rincian-periode', 'November 2026:')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan');

            // Pastikan halaman tidak reload penuh (marker masih true)
            $marker = $browser->script('return window.__pbi34NoReloadMarker === true;')[0];
            $this->assertTrue($marker);
        });
    }

    /**
     * TC04-09 (Exception) | TS04-06: Rentang tanggal tanpa laporan menampilkan informasi data tidak ditemukan.
     */
    public function test_tc04_09_rentang_tanggal_kosong_menampilkan_empty_state(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2024-01-01';",
                    "document.getElementById('tren_tanggal_akhir').value = '2024-01-05';",
                ]);

            $browser->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-empty-state', 'Belum terdapat data laporan pada periode yang dipilih.')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 0 Laporan');
        });
    }

    /**
     * TC04-10 (Exception) | TS04-06: Rentang tanggal tidak valid (awal > akhir) menampilkan pesan kesalahan.
     */
    public function test_tc04_10_rentang_tanggal_tidak_valid_menampilkan_pesan_kesalahan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@grafik-tren-section')
                ->script([
                    "document.getElementById('tren_tanggal_mulai').value = '2026-11-10';",
                    "document.getElementById('tren_tanggal_akhir').value = '2026-11-01';",
                ]);

            $browser->press('@btn-terapkan-tren')
                ->waitForTextIn('@tren-notifikasi', 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.')
                ->assertSeeIn('@tren-notifikasi', 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');
        });
    }

    /**
     * TC04-11 (Exception) | TS04-07: Pengguna belum login (GUEST) diarahkan ke halaman login.
     */
    public function test_tc04_11_guest_belum_login_diarahkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('dashboard'))
                ->assertPathIs('/login')
                ->assertSee('Masuk');
        });
    }

    /**
     * TC04-12 (Exception) | TS04-08: Simulasi gangguan database menampilkan pesan gagal tanpa crash.
     */
    public function test_tc04_12_gangguan_database_menampilkan_pesan_kegagalan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', ['simulate_db_error' => 1]))
                ->waitFor('@tren-notifikasi')
                ->assertSeeIn('@tren-notifikasi', 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.');
        });
    }

    /**
     * TC04-13 (Normal) | TS04-09: Admin DSDABM (ADM1) berhasil melihat grafik tren melalui dashboard.
     */
    public function test_tc04_13_admin_dapat_melihat_grafik_tren_melalui_dashboard(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adm1)
                ->visit(route('dashboard', [
                    'periode' => 'harian',
                    'tanggal_mulai' => '2026-11-01',
                    'tanggal_akhir' => '2026-11-05',
                ]))
                ->waitFor('@grafik-tren-section')
                ->assertSee('Grafik Tren Laporan per Periode')
                ->assertPresent('@canvas-grafik-tren')
                ->assertSeeIn('@tren-periode-label', 'Periode: Harian')
                ->assertSeeIn('@tren-total-aduan', 'Total Aduan: 4 Laporan');
        });
    }
}

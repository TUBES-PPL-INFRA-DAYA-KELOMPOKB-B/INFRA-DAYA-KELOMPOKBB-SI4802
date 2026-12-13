<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi35RankingData;
use Tests\DuskTestCase;

/**
 * Laravel Dusk Browser Test (E2E) PBI-35: Tabel Ranking Kecamatan (IFD-36)
 * Mencakup TC05-01 s/d TC05-13 dan seluruh skenario interaksi antarmuka Bagian 6.3.
 */
class Pbi35RankingKecamatanBrowserTest extends DuskTestCase
{
    use SeedsPbi35RankingData;

    /**
     * TC05-01..TC05-06 (Normal) | TS05-01..TS05-04:
     * PIM1 membuka dashboard, melihat 30 kecamatan, kolom Ranking/Nama Kecamatan/Jumlah Aduan,
     * urutan Coblong (5), Gedebage (3), Sukajadi (2), dan Antapani (0), serta READ-ONLY.
     */
    public function test_tc05_01_sampai_06_pimpinan_melihat_tabel_ranking_30_kecamatan_dan_urutan_benar(): void
    {
        $countBefore = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->assertSeeIn('@ranking-kecamatan-section', 'Tabel Ranking Kecamatan')
                ->assertSeeIn('@ranking-total-kecamatan', 'Cakupan: 30 Kecamatan')
                ->assertSeeIn('@ranking-total-aduan', 'Total Aduan: 10 Laporan')
                ->assertSeeIn('@tabel-ranking-kecamatan thead', 'Ranking')
                ->assertSeeIn('@tabel-ranking-kecamatan thead', 'Nama Kecamatan')
                ->assertSeeIn('@tabel-ranking-kecamatan thead', 'Jumlah Aduan');

            $rowCount = $browser->script("return document.querySelectorAll('#rankingTableBody tr').length;")[0];
            $this->assertSame(30, $rowCount);

            $topThree = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 3).map(tr => [
                    Number(tr.dataset.ranking),
                    tr.dataset.kecamatan,
                    Number(tr.dataset.jumlah)
                ]);
            ")[0];

            $this->assertSame([
                [1, 'Coblong', 5],
                [2, 'Gedebage', 3],
                [3, 'Sukajadi', 2],
            ], $topThree);

            // TC05-06: KEC4 Antapani tetap tampil dengan jumlah 0
            $antapani = $browser->script("
                const row = document.querySelector('#rankingTableBody tr[data-kecamatan=\"Antapani\"]');
                return row ? { ranking: Number(row.dataset.ranking), jumlah: Number(row.dataset.jumlah) } : null;
            ")[0];
            $this->assertNotNull($antapani);
            $this->assertSame(0, $antapani['jumlah']);
        });

        // AC05-16: Pastikan operasi READ-ONLY
        $this->assertSame($countBefore, LaporanKerusakan::count());
    }

    /**
     * TC05-07 (Normal) | TS05-05: Filter PERIODE_VALID memperbarui jumlah dan urutan ranking tanpa reload halaman.
     */
    public function test_tc05_07_filter_periode_valid_memperbarui_jumlah_dan_urutan_ranking_dinamis(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->script([
                    'window.__pbi35NoReloadMarker = true;',
                    "document.getElementById('ranking_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('ranking_tanggal_akhir').value = '2026-11-10';",
                ]);

            $browser->press('@btn-terapkan-ranking')
                ->waitForTextIn('@ranking-total-aduan', 'Total Aduan: 6 Laporan')
                ->assertSeeIn('@ranking-total-kecamatan', 'Cakupan: 30 Kecamatan');

            $topThree = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 3).map(tr => [
                    Number(tr.dataset.ranking),
                    tr.dataset.kecamatan,
                    Number(tr.dataset.jumlah)
                ]);
            ")[0];

            // Urutan berubah: Gedebage (3) #1, Sukajadi (2) #2, Coblong (1) #3
            $this->assertSame([
                [1, 'Gedebage', 3],
                [2, 'Sukajadi', 2],
                [3, 'Coblong', 1],
            ], $topThree);

            $marker = $browser->script('return window.__pbi35NoReloadMarker === true;')[0];
            $this->assertTrue($marker);
        });
    }

    /**
     * TC05-08 (Exception) | TS05-06: Periode tanpa data laporan menampilkan informasi data ranking belum tersedia.
     */
    public function test_tc05_08_periode_kosong_menampilkan_empty_state_ranking(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->script([
                    "document.getElementById('ranking_tanggal_mulai').value = '2025-01-01';",
                    "document.getElementById('ranking_tanggal_akhir').value = '2025-01-31';",
                ]);

            $browser->press('@btn-terapkan-ranking')
                ->waitForTextIn('@ranking-empty-state', 'Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.')
                ->assertSeeIn('@ranking-total-aduan', 'Total Aduan: 0 Laporan');
        });
    }

    /**
     * TC05-09 (Exception) | TS05-06: Rentang tanggal tidak valid menampilkan pesan kesalahan.
     */
    public function test_tc05_09_rentang_tanggal_tidak_valid_menampilkan_pesan_kesalahan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->script([
                    "document.getElementById('ranking_tanggal_mulai').value = '2026-11-15';",
                    "document.getElementById('ranking_tanggal_akhir').value = '2026-11-01';",
                ]);

            $browser->press('@btn-terapkan-ranking')
                ->waitForTextIn('@ranking-notifikasi', 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.')
                ->assertSeeIn('@ranking-notifikasi', 'Rentang tanggal tidak valid.');
        });
    }

    /**
     * TC05-10 (Normal) | TS05-07: Dua kecamatan dengan jumlah sama diurutkan konsisten (A-Z).
     */
    public function test_tc05_10_dua_kecamatan_jumlah_sama_diurutkan_konsisten(): void
    {
        // Tambah 3 laporan di Buahbatu -> seri 3 dengan Gedebage
        $this->insertFixtureLaporan('INFRA-35-011', 'Buahbatu', '2026-11-02 08:00:00');
        $this->insertFixtureLaporan('INFRA-35-012', 'Buahbatu', '2026-11-03 08:00:00');
        $this->insertFixtureLaporan('INFRA-35-013', 'Buahbatu', '2026-11-04 08:00:00');

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section');

            $topFour = $browser->script("
                return Array.from(document.querySelectorAll('#rankingTableBody tr')).slice(0, 4).map(tr => [
                    Number(tr.dataset.ranking),
                    tr.dataset.kecamatan,
                    Number(tr.dataset.jumlah)
                ]);
            ")[0];

            $this->assertSame([
                [1, 'Coblong', 5],
                [2, 'Buahbatu', 3],
                [3, 'Gedebage', 3],
                [4, 'Sukajadi', 2],
            ], $topFour);
        });
    }

    /**
     * TC05-11 (Exception) | TS05-08: Pengguna belum login (GUEST) diarahkan ke halaman login.
     */
    public function test_tc05_11_guest_diarahkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('dashboard'))
                ->assertPathIs('/login')
                ->assertSee('Masuk');
        });
    }

    /**
     * TC05-12 (Exception) | TS05-09: Simulasi gangguan database menampilkan pesan kegagalan tanpa crash.
     */
    public function test_tc05_12_gangguan_database_menampilkan_pesan_kegagalan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', ['simulate_ranking_db_error' => 1]))
                ->waitFor('@ranking-notifikasi')
                ->assertSeeIn('@ranking-notifikasi', 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.');
        });
    }

    /**
     * TC05-13 (Normal) | TS05-10: Admin DSDABM (ADM1) berhasil melihat tabel ranking kecamatan.
     */
    public function test_tc05_13_admin_melihat_tabel_ranking_kecamatan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adm1)
                ->visit(route('dashboard'))
                ->waitFor('@ranking-kecamatan-section')
                ->assertSeeIn('@ranking-kecamatan-section', 'Tabel Ranking Kecamatan')
                ->assertSeeIn('@ranking-total-kecamatan', 'Cakupan: 30 Kecamatan')
                ->assertSeeIn('@ranking-total-aduan', 'Total Aduan: 10 Laporan')
                ->assertSeeIn('@tabel-ranking-kecamatan', 'Coblong');
        });
    }
}

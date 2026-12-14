<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsPbi36KpiData;
use Tests\DuskTestCase;

/**
 * Laravel Dusk Browser Test (E2E) PBI-36: Indikator KPI Dinas (IFD-37)
 * Mencakup interaksi antarmuka Bagian 6.3 dan TC06-01..04, TC06-06..09, TC06-11..14.
 * Catatan Bagian 0: TC06-05 & TC06-10 (perhitungan SLA numerik) NOT RUN karena ketentuan SLA [BELUM DIISI].
 */
class Pbi36KpiDinasBrowserTest extends DuskTestCase
{
    use SeedsPbi36KpiData;

    /**
     * TC06-01..04, TC06-06, TC06-14 (Normal):
     * PIM1 membuka Dashboard Analitik & KPI tanpa filter, melihat 4 indikator (Masuk=4, Selesai=2, 50%,
     * SLA belum ditetapkan tanpa angka), grafik distribusi 30 kecamatan (Coblong 2, Gedebage 1, Sukajadi 1),
     * serta operasi READ-ONLY.
     */
    public function test_tc06_01_sampai_06_dan_14_pimpinan_melihat_indikator_kpi_dan_distribusi_30_kecamatan(): void
    {
        $countBefore = LaporanKerusakan::count();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->assertSeeIn('@kpi-dinas-section', 'Indikator KPI Dinas')
                ->assertSeeIn('@kpi-cakupan-wilayah', 'Cakupan: 30 Kecamatan')
                ->assertSeeIn('@kpi-laporan-masuk', '4')
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '50%')
                ->assertSeeIn('@kpi-pemenuhan-sla', 'Ketentuan SLA belum ditetapkan.')
                ->assertPresent('@canvas-kpi-distribusi-kecamatan');

            $chipCount = $browser->script("return document.querySelectorAll('#kpiDistribusiRincian > span').length;")[0];
            $this->assertSame(30, $chipCount);

            $distribusiCheck = $browser->script("
                const getVal = (name) => Number(document.querySelector('#kpiDistribusiRincian span[data-kecamatan=\"' + name + '\"]')?.dataset.jumlah ?? -1);
                return [getVal('Coblong'), getVal('Gedebage'), getVal('Sukajadi'), getVal('Antapani')];
            ")[0];

            $this->assertSame([2, 1, 1, 0], $distribusiCheck);
        });

        // AC06-15: Read-only check
        $this->assertSame($countBefore, LaporanKerusakan::count());
    }

    /**
     * TC06-07 (Normal) | TS06-06: Memilih PERIODE_VALID (2026-11-01 s/d 2026-11-10) memperbarui seluruh indikator & distribusi.
     */
    public function test_tc06_07_filter_periode_valid_memperbarui_seluruh_indikator_dan_grafik_dinamis(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->script([
                    'window.__pbi36NoReloadMarker = true;',
                    "document.getElementById('kpi_tanggal_mulai').value = '2026-11-01';",
                    "document.getElementById('kpi_tanggal_akhir').value = '2026-11-10';",
                ]);

            $browser->press('@btn-terapkan-kpi')
                ->waitForTextIn('@kpi-laporan-masuk', '3')
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '66.7%')
                ->assertSeeIn('@kpi-pemenuhan-sla', 'Ketentuan SLA belum ditetapkan.');

            $distribusiCheck = $browser->script("
                const getVal = (name) => Number(document.querySelector('#kpiDistribusiRincian span[data-kecamatan=\"' + name + '\"]')?.dataset.jumlah ?? -1);
                return [getVal('Coblong'), getVal('Gedebage'), getVal('Sukajadi')];
            ")[0];

            $this->assertSame([1, 1, 1], $distribusiCheck);

            $marker = $browser->script('return window.__pbi36NoReloadMarker === true;')[0];
            $this->assertTrue($marker);
        });
    }

    /**
     * TC06-08 (Exception) | TS06-06: Periode tanpa data menampilkan empty state & menyembunyikan angka di luar periode.
     */
    public function test_tc06_08_periode_kosong_menampilkan_empty_state_kpi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->script([
                    "document.getElementById('kpi_tanggal_mulai').value = '2025-01-01';",
                    "document.getElementById('kpi_tanggal_akhir').value = '2025-01-31';",
                ]);

            $browser->press('@btn-terapkan-kpi')
                ->waitForTextIn('@kpi-empty-state', 'Belum terdapat data laporan pada periode yang dipilih.');

            $isHidden = $browser->script("return document.getElementById('kpiContentWrapper').classList.contains('hidden');")[0];
            $this->assertTrue($isHidden);
        });
    }

    /**
     * TC06-09 (Exception) | TS06-06: Rentang tanggal tidak valid menampilkan pesan kesalahan.
     */
    public function test_tc06_09_rentang_tanggal_tidak_valid_menampilkan_pesan_kesalahan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->script([
                    "document.getElementById('kpi_tanggal_mulai').value = '2026-11-15';",
                    "document.getElementById('kpi_tanggal_akhir').value = '2026-11-01';",
                ]);

            $browser->press('@btn-terapkan-kpi')
                ->waitForTextIn('@kpi-notifikasi', 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.');
        });
    }

    /**
     * TC06-11 (Normal) | TS06-08: Admin DSDABM (ADM1) berhasil mengakses Dashboard Analitik & KPI.
     */
    public function test_tc06_11_admin_melihat_dashboard_kpi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adm1)
                ->visit(route('dashboard'))
                ->waitFor('@kpi-dinas-section')
                ->assertSeeIn('@kpi-dinas-section', 'Indikator KPI Dinas')
                ->assertSeeIn('@kpi-laporan-masuk', '4')
                ->assertSeeIn('@kpi-laporan-selesai', '2')
                ->assertSeeIn('@kpi-persentase-penyelesaian', '50%');
        });
    }

    /**
     * TC06-12 (Exception) | TS06-09: GUEST belum login diarahkan ke halaman login.
     */
    public function test_tc06_12_guest_diarahkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('dashboard'))
                ->assertPathIs('/login')
                ->assertSee('Masuk');
        });
    }

    /**
     * TC06-13 (Exception) | TS06-10: Simulasi gangguan database menampilkan pesan kegagalan aman tanpa crash.
     */
    public function test_tc06_13_gangguan_database_menampilkan_pesan_kegagalan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pim1)
                ->visit(route('dashboard', ['simulate_kpi_db_error' => 1]))
                ->waitFor('@kpi-notifikasi')
                ->assertSeeIn('@kpi-notifikasi', 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.');
        });
    }
}

<?php

namespace Tests\Browser\Scenarios;

use ReflectionMethod;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * Grouped Test Scenario Suite — PBI-37: Rekap Laporan Periodik (IFD-38) — TS37-01 s.d. TS37-16
 *
 * Setiap method mewakili 1 Test Scenario (TS) sesuai dokumen PRD/Jira dan menjalankan
 * seluruh Test Case (TC) di dalamnya secara berurutan. Setiap kali 1 TS selesai,
 * seluruh jendela browser ditutup (`$this->closeAll()`) sebelum otomatis lanjut ke TS berikutnya.
 *
 * Contoh perintah:
 *   php artisan dusk tests/Browser/Scenarios/PBI37ScenariosTest.php
 *   php artisan dusk --filter=test_ts37_01
 */
class PBI37ScenariosTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    /**
     * Menjalankan satu test case terisolasi (fresh container & state) tanpa meninggalkan mock.
     */
    private function executeTc(string $tcClass, string $method): void
    {
        /** @var DuskTestCase $instance */
        $instance = new $tcClass($method);

        $setUp = new ReflectionMethod($instance, 'setUp');
        $setUp->invoke($instance);

        try {
            $instance->{$method}();
        } finally {
            // Tutup browser hanya pada level TS (bukan antar TC di dalam TS yang sama),
            // namun bersihkan aplikasi Laravel agar mock tidak bocor ke TC berikutnya.
            $appProp = new \ReflectionProperty($instance, 'app');
            $app = $appProp->getValue($instance);
            if ($app !== null) {
                $app->flush();
            }
        }
    }

    protected function tearDown(): void
    {
        $this->closeAll();
        parent::tearDown();
    }

    /**
     * TS37-01 [Normal]: Admin dan Pimpinan mengakses rekap dengan periode awal
     * Test Case: TC37-01, TC37-02
     */
    public function test_ts37_01(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_01_PeriodeAwalWibTest::class, 'test_tc37_01_periode_awal_wib');
        $this->executeTc(\Tests\Browser\PBI37\TC37_02_AksesPimpinanModeBacaTest::class, 'test_tc37_02_akses_pimpinan_mode_baca');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-02 [Normal]: Rekap dan persentase sesuai jumlah laporan
     * Test Case: TC37-03, TC37-28
     */
    public function test_ts37_02(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_03_RingkasanStatistikDanPersentaseTest::class, 'test_tc37_03_ringkasan_statistik_dan_persentase');
        $this->executeTc(\Tests\Browser\PBI37\TC37_28_PembulatanPersentasePecahanBerulangTest::class, 'test_tc37_28_pembulatan_persentase_pecahan_berulang');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-03 [Normal]: Batas tanggal, periode satu hari, dan konversi WIB bekerja benar
     * Test Case: TC37-04, TC37-05, TC37-21
     */
    public function test_ts37_03(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_04_BatasPeriodeL1SampaiL4Test::class, 'test_tc37_04_batas_periode_l1_sampai_l4');
        $this->executeTc(\Tests\Browser\PBI37\TC37_05_FilterPeriodeSatuHariTest::class, 'test_tc37_05_filter_periode_satu_hari');
        $this->executeTc(\Tests\Browser\PBI37\TC37_21_KonversiBatasHariUtcKeWibTest::class, 'test_tc37_21_konversi_batas_hari_utc_ke_wib');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-04 [Exception]: Input tanggal kosong, tidak valid, atau terbalik ditolak
     * Test Case: TC37-06, TC37-07, TC37-08
     */
    public function test_ts37_04(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_06_ValidasiTanggalKosongTerpisahTest::class, 'test_tc37_06_validasi_tanggal_kosong_terpisah');
        $this->executeTc(\Tests\Browser\PBI37\TC37_07_ValidasiTanggalRequestLangsungInvalidTest::class, 'test_tc37_07_validasi_tanggal_request_langsung_invalid');
        $this->executeTc(\Tests\Browser\PBI37\TC37_08_ValidasiUrutanTanggalTerbalikTest::class, 'test_tc37_08_validasi_urutan_tanggal_terbalik');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-05 [Normal]: Periode tanpa data ditampilkan tanpa persentase menyesatkan
     * Test Case: TC37-09
     */
    public function test_ts37_05(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_09_PeriodeTanpaLaporanKosongTest::class, 'test_tc37_09_periode_tanpa_laporan_kosong');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-06 [Normal dan Exception]: Pagination mempertahankan periode dan ringkasan keseluruhan
     * Test Case: TC37-10, TC37-11, TC37-27
     */
    public function test_ts37_06(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_10_PaginasiDuaPuluhLimaLaporanTest::class, 'test_tc37_10_paginasi_dua_puluh_lima_laporan');
        $this->executeTc(\Tests\Browser\PBI37\TC37_11_FilterBaruKembaliKeHalamanSatuTest::class, 'test_tc37_11_filter_baru_kembali_ke_halaman_satu');
        $this->executeTc(\Tests\Browser\PBI37\TC37_27_HalamanMelebihiBatasDanParamInvalidTest::class, 'test_tc37_27_halaman_melebihi_batas_dan_param_invalid');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-07 [Normal]: Urutan laporan stabil pada waktu pembuatan yang sama
     * Test Case: TC37-12
     */
    public function test_ts37_07(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_12_UrutanTieBreakerIdMenurunTest::class, 'test_tc37_12_urutan_tie_breaker_id_menurun');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-08 [Normal dan Exception]: Detail menampilkan laporan yang benar dan mempertahankan konteks kembali
     * Test Case: TC37-13, TC37-14
     */
    public function test_ts37_08(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_13_DetailLaporanDanKembaliKeRekapTest::class, 'test_tc37_13_detail_laporan_dan_kembali_ke_rekap');
        $this->executeTc(\Tests\Browser\PBI37\TC37_14_DetailLaporanIdTidakTersediaTest::class, 'test_tc37_14_detail_laporan_id_tidak_tersedia');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-09 [Normal]: Reset mengembalikan periode awal
     * Test Case: TC37-15
     */
    public function test_ts37_09(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_15_ResetKembaliKePeriodeAwalDanHalSatuTest::class, 'test_tc37_15_reset_kembali_ke_periode_awal_dan_hal_satu');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-10 [Exception]: Warga, petugas, dan pengguna tanpa sesi tidak dapat mengakses rekap
     * Test Case: TC37-16, TC37-17
     */
    public function test_ts37_10(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_16_WargaDanPetugasDitolakAksesTest::class, 'test_tc37_16_warga_dan_petugas_ditolak_akses');
        $this->executeTc(\Tests\Browser\PBI37\TC37_17_TamuTanpaSesiDitolakAksesTest::class, 'test_tc37_17_tamu_tanpa_sesi_ditolak_akses');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-11 [Normal]: Pemilihan periode menggunakan tanggal pembuatan, bukan pembaruan
     * Test Case: TC37-18, TC37-19
     */
    public function test_ts37_11(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_18_MasukBerdasarkanCreatedAtBukanUpdatedAtTest::class, 'test_tc37_18_masuk_berdasarkan_created_at_bukan_updated_at');
        $this->executeTc(\Tests\Browser\PBI37\TC37_19_TidakMasukHanyaKarenaUpdatedAtTest::class, 'test_tc37_19_tidak_masuk_hanya_karena_updated_at');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-12 [Normal]: Status terbaru tercermin setelah pemuatan ulang
     * Test Case: TC37-20
     */
    public function test_ts37_12(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_20_StatusTerbaruSetelahPerubahanFixtureTest::class, 'test_tc37_20_status_terbaru_setelah_perubahan_fixture');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-13 [Normal dan Exception]: Kegagalan pengambilan data dibedakan dari hasil kosong dan dapat dicoba kembali
     * Test Case: TC37-22, TC37-23
     */
    public function test_ts37_13(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_22_SimulasiKegagalanQueryDataTest::class, 'test_tc37_22_simulasi_kegagalan_query_data');
        $this->executeTc(\Tests\Browser\PBI37\TC37_23_PemulihanCobaLagiSetelahGagalTest::class, 'test_tc37_23_pemulihan_coba_lagi_setelah_gagal');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-14 [Normal]: Referensi wilayah tidak lengkap tidak menghilangkan laporan dari total
     * Test Case: TC37-24
     */
    public function test_ts37_14(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_24_RelasiWilayahHilangTetapDihitungTest::class, 'test_tc37_24_relasi_wilayah_hilang_tetap_dihitung');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-15 [Normal]: Rekap tidak mengubah data sumber atau mengekspos kredensial
     * Test Case: TC37-25, TC37-26
     */
    public function test_ts37_15(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_25_RekapBersifatBacaSajaTanpaUbahDbTest::class, 'test_tc37_25_rekap_bersifat_baca_saja_tanpa_ubah_db');
        $this->executeTc(\Tests\Browser\PBI37\TC37_26_ResponsTidakMemuatDataSensitifTest::class, 'test_tc37_26_respons_tidak_memuat_data_sensitif');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS37-16 [Normal]: Periode dan makna informasi rekap dijelaskan pada tampilan
     * Test Case: TC37-29
     */
    public function test_ts37_16(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI37\TC37_29_LabelPeriodeDasarTanggalDanWaktuWibTest::class, 'test_tc37_29_label_periode_dasar_tanggal_dan_waktu_wib');
        } finally {
            $this->closeAll();
        }
    }
}

<?php

namespace Tests\Browser\Scenarios;

use ReflectionMethod;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * Grouped Test Scenario Suite — PBI-38: Ekspor Dokumen PDF/Excel (IFD-39) — TS38-01 s.d. TS38-17
 *
 * Setiap method mewakili 1 Test Scenario (TS) sesuai dokumen PRD/Jira dan menjalankan
 * seluruh Test Case (TC) di dalamnya secara berurutan. Setiap kali 1 TS selesai,
 * seluruh jendela browser ditutup (`$this->closeAll()`) sebelum otomatis lanjut ke TS berikutnya.
 *
 * Contoh perintah:
 *   php artisan dusk tests/Browser/Scenarios/PBI38ScenariosTest.php
 *   php artisan dusk --filter=test_ts38_01
 */
class PBI38ScenariosTest extends DuskTestCase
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
     * TS38-01 [Normal]: Dialog mengambil periode yang telah diterapkan
     * Test Case: TC38-01, TC38-02
     */
    public function test_ts38_01(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_01_BukaDialogEksporAdminDanPimpinanTest::class, 'test_tc38_01_buka_dialog_ekspor_admin_dan_pimpinan');
        $this->executeTc(\Tests\Browser\PBI38\TC38_02_DialogMemakaiPeriodeYangSudahDiterapkanTest::class, 'test_tc38_02_dialog_memakai_periode_yang_sudah_diterapkan');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-02 [Normal]: PDF dan Excel mencakup seluruh hasil tanpa pembatasan halaman
     * Test Case: TC38-03, TC38-04, TC38-05
     */
    public function test_ts38_02(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_03_EksporPdfSemuaDuaPuluhLimaLaporanTest::class, 'test_tc38_03_ekspor_pdf_semua_dua_puluh_lima_laporan');
        $this->executeTc(\Tests\Browser\PBI38\TC38_04_EksporExcelSemuaDuaPuluhLimaLaporanTest::class, 'test_tc38_04_ekspor_excel_semua_dua_puluh_lima_laporan');
        $this->executeTc(\Tests\Browser\PBI38\TC38_05_EksporLintasHalamanDariHalamanKeduaTest::class, 'test_tc38_05_ekspor_lintas_halaman_dari_halaman_kedua');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-03 [Normal]: Filter kategori, kecamatan, dan periode menghasilkan data yang tepat
     * Test Case: TC38-06, TC38-07
     */
    public function test_ts38_03(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_06_KombinasiFilterKategoriDanKecamatanAndTest::class, 'test_tc38_06_kombinasi_filter_kategori_dan_kecamatan_and');
        $this->executeTc(\Tests\Browser\PBI38\TC38_07_BatasPeriodeWibEksporTest::class, 'test_tc38_07_batas_periode_wib_ekspor');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-04 [Exception]: Filter dan format tidak valid ditolak
     * Test Case: TC38-08, TC38-09, TC38-10
     */
    public function test_ts38_04(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_08_TolakPeriodeKosongInvalidAtauTerbalikTest::class, 'test_tc38_08_tolak_periode_kosong_invalid_atau_terbalik');
        $this->executeTc(\Tests\Browser\PBI38\TC38_09_TolakFilterKategoriAtauKecamatanTidakTersediaTest::class, 'test_tc38_09_tolak_filter_kategori_atau_kecamatan_tidak_tersedia');
        $this->executeTc(\Tests\Browser\PBI38\TC38_10_TolakFormatKosongAtauTidakDidukungTest::class, 'test_tc38_10_tolak_format_kosong_atau_tidak_didukung');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-05 [Normal]: Hasil tanpa data tetap menghasilkan dokumen valid
     * Test Case: TC38-11
     */
    public function test_ts38_05(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_11_EksporHasilKosongDokumenValidTest::class, 'test_tc38_11_ekspor_hasil_kosong_dokumen_valid');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-06 [Normal]: Ringkasan, rincian, dan kedua format konsisten
     * Test Case: TC38-12, TC38-13
     */
    public function test_ts38_06(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_12_KonsistensiRingkasanDanJumlahStatusTest::class, 'test_tc38_12_konsistensi_ringkasan_dan_jumlah_status');
        $this->executeTc(\Tests\Browser\PBI38\TC38_13_KonsistensiPdfDanExcelFilterSamaTest::class, 'test_tc38_13_konsistensi_pdf_dan_excel_filter_sama');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-07 [Normal]: Layout PDF dan karakter khusus terbaca
     * Test Case: TC38-14, TC38-15
     */
    public function test_ts38_07(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_14_PdfMultihalamanHeaderBerulangDanNomorHalamanTest::class, 'test_tc38_14_pdf_multihalaman_header_berulang_dan_nomor_halaman');
        $this->executeTc(\Tests\Browser\PBI38\TC38_15_KarakterKhususTetapTerbacaTest::class, 'test_tc38_15_karakter_khusus_tetap_terbaca');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-08 [Exception]: Teks pengguna tidak menjadi formula atau konten aktif
     * Test Case: TC38-16, TC38-17
     */
    public function test_ts38_08(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_16_TeksMenyerupaiFormulaDisimpanSebagaiTeksTest::class, 'test_tc38_16_teks_menyerupai_formula_disimpan_sebagai_teks');
        $this->executeTc(\Tests\Browser\PBI38\TC38_17_JudulHtmlAtauSkripDiEscapePadaPdfTest::class, 'test_tc38_17_judul_html_atau_skrip_di_escape_pada_pdf');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-09 [Normal]: Struktur berkas, tipe konten, nama, dan tipe sel sesuai
     * Test Case: TC38-18, TC38-19
     */
    public function test_ts38_09(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_18_HeaderResponsEkstensiDanNamaBerkasTest::class, 'test_tc38_18_header_respons_ekstensi_dan_nama_berkas');
        $this->executeTc(\Tests\Browser\PBI38\TC38_19_LembarExcelDanTipeSelNumerikDanTeksTest::class, 'test_tc38_19_lembar_excel_dan_tipe_sel_numerik_dan_teks');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-10 [Normal]: Pembatalan dan klik berulang ditangani dengan benar
     * Test Case: TC38-20, TC38-21
     */
    public function test_ts38_10(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_20_BatalDialogTidakMemulaiEksporTest::class, 'test_tc38_20_batal_dialog_tidak_memulai_ekspor');
        $this->executeTc(\Tests\Browser\PBI38\TC38_21_CegahKlikUnduhBerulangSaatProsesTest::class, 'test_tc38_21_cegah_klik_unduh_berulang_saat_proses');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-11 [Exception]: Role tidak berwenang dan sesi tidak valid ditolak
     * Test Case: TC38-22, TC38-23
     */
    public function test_ts38_11(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_22_WargaDanPetugasDitolakEksporTest::class, 'test_tc38_22_warga_dan_petugas_ditolak_ekspor');
        $this->executeTc(\Tests\Browser\PBI38\TC38_23_SesiTidakValidAtauKedaluwarsaDitolakTest::class, 'test_tc38_23_sesi_tidak_valid_atau_kedaluwarsa_ditolak');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-12 [Normal dan Exception]: Kegagalan query/generator ditangani dan dapat dicoba kembali
     * Test Case: TC38-24, TC38-25, TC38-26
     */
    public function test_ts38_12(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_24_SimulasiKegagalanQueryEksporTest::class, 'test_tc38_24_simulasi_kegagalan_query_ekspor');
        $this->executeTc(\Tests\Browser\PBI38\TC38_25_SimulasiKegagalanGeneratorPdfDanExcelTest::class, 'test_tc38_25_simulasi_kegagalan_generator_pdf_dan_excel');
        $this->executeTc(\Tests\Browser\PBI38\TC38_26_CobaLagiDenganFilterDanFormatSebelumnyaTest::class, 'test_tc38_26_coba_lagi_dengan_filter_dan_format_sebelumnya');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-13 [Normal]: Ekspor membaca kondisi terbaru dengan waktu yang jelas
     * Test Case: TC38-27
     */
    public function test_ts38_13(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_27_EksporMemakaiStatusTerbaruDanWaktuEksporTest::class, 'test_tc38_27_ekspor_memakai_status_terbaru_dan_waktu_ekspor');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-14 [Normal]: Referensi tidak lengkap ditangani tanpa kehilangan atau salah mengelompokkan data
     * Test Case: TC38-28
     */
    public function test_ts38_14(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_28_LaporanRelasiHilangPadaSemuaVsFilterTertentuTest::class, 'test_tc38_28_laporan_relasi_hilang_pada_semua_vs_filter_tertentu');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-15 [Normal]: Data sumber dan privasi tetap terjaga
     * Test Case: TC38-29, TC38-30
     */
    public function test_ts38_15(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_29_EksporBersifatBacaSajaTanpaUbahDbTest::class, 'test_tc38_29_ekspor_bersifat_baca_saja_tanpa_ubah_db');
        $this->executeTc(\Tests\Browser\PBI38\TC38_30_EksporTidakMemuatKredensialAtauPiiPelaporTest::class, 'test_tc38_30_ekspor_tidak_memuat_kredensial_atau_pii_pelapor');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-16 [Normal]: Urutan stabil dan setiap laporan muncul sekali
     * Test Case: TC38-31
     */
    public function test_ts38_16(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_31_UrutanEksporCreatedAtDescIdDescTest::class, 'test_tc38_31_urutan_ekspor_created_at_desc_id_desc');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS38-17 [Normal]: Berkas sementara tidak terbuka untuk publik dan dibersihkan
     * Test Case: TC38-32
     */
    public function test_ts38_17(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI38\TC38_32_BerkasSementaraPrivatDanDibersihkanTest::class, 'test_tc38_32_berkas_sementara_privat_dan_dibersihkan');
        } finally {
            $this->closeAll();
        }
    }
}

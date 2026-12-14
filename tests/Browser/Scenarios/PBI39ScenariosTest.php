<?php

namespace Tests\Browser\Scenarios;

use ReflectionMethod;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * Grouped Test Scenario Suite — PBI-39: Rekapitulasi per Kategori (IFD-40) — TS39-01 s.d. TS39-16
 *
 * Setiap method mewakili 1 Test Scenario (TS) sesuai dokumen PRD/Jira dan menjalankan
 * seluruh Test Case (TC) di dalamnya secara berurutan. Setiap kali 1 TS selesai,
 * seluruh jendela browser ditutup (`$this->closeAll()`) sebelum otomatis lanjut ke TS berikutnya.
 *
 * Contoh perintah:
 *   php artisan dusk tests/Browser/Scenarios/PBI39ScenariosTest.php
 *   php artisan dusk --filter=test_ts39_01
 */
class PBI39ScenariosTest extends DuskTestCase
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
     * TS39-01 [Normal]: Admin dan Pimpinan membuka rekapitulasi
     * Test Case: TC39-01, TC39-02
     */
    public function test_ts39_01(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_01_PeriodeAwalWibTabelDanGrafikTest::class, 'test_tc39_01_periode_awal_wib_tabel_dan_grafik');
        $this->executeTc(\Tests\Browser\PBI39\TC39_02_AksesPimpinanModeBacaTest::class, 'test_tc39_02_akses_pimpinan_mode_baca');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-02 [Normal]: Jumlah kategori, status, dan persentase sesuai data
     * Test Case: TC39-03, TC39-04, TC39-05, TC39-06
     */
    public function test_ts39_02(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_03_TotalKategoriDanKeseluruhanD20Test::class, 'test_tc39_03_total_kategori_dan_keseluruhan_d20');
        $this->executeTc(\Tests\Browser\PBI39\TC39_04_JumlahSetiapStatusPerKategoriTest::class, 'test_tc39_04_jumlah_setiap_status_per_kategori');
        $this->executeTc(\Tests\Browser\PBI39\TC39_05_DistribusiDanPenyelesaianKategoriTest::class, 'test_tc39_05_distribusi_dan_penyelesaian_kategori');
        $this->executeTc(\Tests\Browser\PBI39\TC39_06_RumusPersentaseKeseluruhanBerbobotTest::class, 'test_tc39_06_rumus_persentase_keseluruhan_berbobot');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-03 [Normal]: Kategori tanpa laporan dan periode kosong ditampilkan dengan benar
     * Test Case: TC39-07, TC39-08, TC39-09
     */
    public function test_ts39_03(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_07_KategoriKosongTetapMunculDistribusiNolTest::class, 'test_tc39_07_kategori_kosong_tetap_muncul_distribusi_nol');
        $this->executeTc(\Tests\Browser\PBI39\TC39_08_PeriodeTanpaLaporanSemuaNolDanStripTest::class, 'test_tc39_08_periode_tanpa_laporan_semua_nol_dan_strip');
        $this->executeTc(\Tests\Browser\PBI39\TC39_09_MasterKategoriBelumTersediaTest::class, 'test_tc39_09_master_kategori_belum_tersedia');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-04 [Normal]: Batas periode, periode satu hari, dan zona waktu WIB sesuai
     * Test Case: TC39-10, TC39-11, TC39-27
     */
    public function test_ts39_04(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_10_BatasAwalDanAkhirPeriodeWibTest::class, 'test_tc39_10_batas_awal_dan_akhir_periode_wib');
        $this->executeTc(\Tests\Browser\PBI39\TC39_11_FilterPeriodeSatuHariTest::class, 'test_tc39_11_filter_periode_satu_hari');
        $this->executeTc(\Tests\Browser\PBI39\TC39_27_KonversiBatasZonaWaktuUtcKeWibTest::class, 'test_tc39_27_konversi_batas_zona_waktu_utc_ke_wib');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-05 [Exception]: Periode kosong, tidak valid, atau terbalik ditolak
     * Test Case: TC39-12, TC39-13
     */
    public function test_ts39_05(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_12_TolakTanggalKosongAtauInvalidTest::class, 'test_tc39_12_tolak_tanggal_kosong_atau_invalid');
        $this->executeTc(\Tests\Browser\PBI39\TC39_13_TolakUrutanTanggalTerbalikTest::class, 'test_tc39_13_tolak_urutan_tanggal_terbalik');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-06 [Normal]: Tabel/grafik konsisten dan kategori dikelompokkan berdasarkan ID
     * Test Case: TC39-14, TC39-15, TC39-16
     */
    public function test_ts39_06(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_14_KonsistensiNilaiDanUrutanTabelDanGrafikTest::class, 'test_tc39_14_konsistensi_nilai_dan_urutan_tabel_dan_grafik');
        $this->executeTc(\Tests\Browser\PBI39\TC39_15_UrutanAlfabetisDenganTieBreakerIdTest::class, 'test_tc39_15_urutan_alfabetis_dengan_tie_breaker_id');
        $this->executeTc(\Tests\Browser\PBI39\TC39_16_DuaKategoriNamaSamaIdBerbedaTidakDigabungTest::class, 'test_tc39_16_dua_kategori_nama_sama_id_berbeda_tidak_digabung');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-07 [Normal]: Rincian dan pagination mempertahankan kategori serta periode
     * Test Case: TC39-17, TC39-18, TC39-19
     */
    public function test_ts39_07(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_17_LihatLaporanHanyaKategoriDanPeriodeTerpilihTest::class, 'test_tc39_17_lihat_laporan_hanya_kategori_dan_periode_terpilih');
        $this->executeTc(\Tests\Browser\PBI39\TC39_18_PaginasiRincianKategoriDuaPuluhLimaLaporanTest::class, 'test_tc39_18_paginasi_rincian_kategori_dua_puluh_lima_laporan');
        $this->executeTc(\Tests\Browser\PBI39\TC39_19_KembaliKeRekapitulasiMempertahankanPeriodeTest::class, 'test_tc39_19_kembali_ke_rekapitulasi_mempertahankan_periode');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-08 [Normal]: Reset mengembalikan periode awal
     * Test Case: TC39-20
     */
    public function test_ts39_08(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_20_ResetKembaliKePeriodeAwalWibTest::class, 'test_tc39_20_reset_kembali_ke_periode_awal_wib');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-09 [Exception]: Kategori tidak tersedia dan akses tidak berwenang ditolak
     * Test Case: TC39-21, TC39-22, TC39-23
     */
    public function test_ts39_09(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_21_AksesRincianKategoriTidakTersediaDitolakTest::class, 'test_tc39_21_akses_rincian_kategori_tidak_tersedia_ditolak');
        $this->executeTc(\Tests\Browser\PBI39\TC39_22_WargaDanPetugasDitolakAksesTest::class, 'test_tc39_22_warga_dan_petugas_ditolak_akses');
        $this->executeTc(\Tests\Browser\PBI39\TC39_23_TamuTanpaSesiDitolakAksesTest::class, 'test_tc39_23_tamu_tanpa_sesi_ditolak_akses');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-10 [Normal]: Laporan dengan kategori tidak tersedia tetap tercakup
     * Test Case: TC39-24
     */
    public function test_ts39_10(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_24_LaporanReferensiKategoriHilangMasukPenandaTest::class, 'test_tc39_24_laporan_referensi_kategori_hilang_masuk_penanda');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-11 [Normal]: Perubahan status dan kategori tercermin setelah pemuatan ulang
     * Test Case: TC39-25, TC39-26
     */
    public function test_ts39_11(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_25_PerubahanStatusTercerminSetelahMuatUlangTest::class, 'test_tc39_25_perubahan_status_tercermin_setelah_muat_ulang');
        $this->executeTc(\Tests\Browser\PBI39\TC39_26_PindahKategoriTercerminSetelahMuatUlangTest::class, 'test_tc39_26_pindah_kategori_tercermin_setelah_muat_ulang');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-12 [Normal dan Exception]: Kegagalan dibedakan dari hasil kosong dan dapat dicoba kembali
     * Test Case: TC39-28, TC39-29
     */
    public function test_ts39_12(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_28_SimulasiKegagalanQueryDataTest::class, 'test_tc39_28_simulasi_kegagalan_query_data');
        $this->executeTc(\Tests\Browser\PBI39\TC39_29_PemulihanCobaLagiSetelahGagalTest::class, 'test_tc39_29_pemulihan_coba_lagi_setelah_gagal');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-13 [Normal]: Data sumber dan informasi pribadi tetap terjaga
     * Test Case: TC39-30, TC39-31
     */
    public function test_ts39_13(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_30_RekapKategoriBacaSajaTanpaUbahDbTest::class, 'test_tc39_30_rekap_kategori_baca_saja_tanpa_ubah_db');
        $this->executeTc(\Tests\Browser\PBI39\TC39_31_ResponsTidakMemuatDataSensitifTest::class, 'test_tc39_31_respons_tidak_memuat_data_sensitif');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-14 [Normal]: Pembulatan persentase tidak mengubah jumlah dasar
     * Test Case: TC39-32
     */
    public function test_ts39_14(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_32_PembulatanPersentasePecahanBerulangTest::class, 'test_tc39_32_pembulatan_persentase_pecahan_berulang');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-15 [Normal dan Exception]: Nomor halaman rincian ditangani sesuai ketentuan
     * Test Case: TC39-33
     */
    public function test_ts39_15(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_33_HalamanMelebihiBatasDanParamInvalidTest::class, 'test_tc39_33_halaman_melebihi_batas_dan_param_invalid');
        } finally {
            $this->closeAll();
        }
    }
    /**
     * TS39-16 [Exception]: Label kategori tidak dieksekusi sebagai konten aktif
     * Test Case: TC39-34
     */
    public function test_ts39_16(): void
    {
        try {
        $this->executeTc(\Tests\Browser\PBI39\TC39_34_NamaKategoriHtmlAtauSkripDiEscapeTest::class, 'test_tc39_34_nama_kategori_html_atau_skrip_di_escape');
        } finally {
            $this->closeAll();
        }
    }
}

<?php

namespace Tests\Browser\Scenarios;

use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/** PBI-16 (IFD-19) — 12 skenario, 24 test case. */
class PBI16ScenariosTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    /** TS16-01 [Normal] Daftar laporan siap disposisi — TC16-01, TC16-05 */
    public function test_ts16_01(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_01_DaftarSiapDisposisiTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_05_DaftarKosongTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-02 [Normal & Exception] Pencarian tiket, judul dan reset — TC16-02, TC16-03, TC16-04 */
    public function test_ts16_02(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_02_CariTiketJudulTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_03_PencarianNihilTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_04_ResetPencarianTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-03 [Normal] Ringkasan laporan dan pilihan petugas — TC16-06, TC16-07 */
    public function test_ts16_03(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_06_DetailLaporanTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_07_PilihanPetugasAktifTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-04 [Normal] Terbitkan dan periksa disposisi — TC16-09, TC16-24 */
    public function test_ts16_04(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_09_TerbitkanDisposisiTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_24_DetailSetelahSimpanTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-05 [Exception] Petugas tidak tersedia atau tidak valid — TC16-08, TC16-10, TC16-11 */
    public function test_ts16_05(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_08_TanpaPetugasAktifTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_10_PetugasKosongTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_11_PetugasTidakValidTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-06 [Exception] Instruksi wajib diisi — TC16-12 */
    public function test_ts16_06(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_12_InstruksiKosongTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-07 [Normal] Batalkan disposisi — TC16-13 */
    public function test_ts16_07(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_13_BatalDisposisiTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-08 [Exception] Laporan tidak memenuhi syarat — TC16-14, TC16-15, TC16-16, TC16-23 */
    public function test_ts16_08(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_14_StatusTidakLayakTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_15_LaporanTidakAdaTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_16_SudahDitugaskanTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_23_StatusBerubahTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-09 [Exception] Pembatasan akses disposisi — TC16-17, TC16-18 */
    public function test_ts16_09(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_17_AksesNonAdminTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_18_AksesTamuTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-10 [Exception] Field otomatis ditentukan server — TC16-19 */
    public function test_ts16_10(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_19_FieldOtomatisTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-11 [Exception] Rollback penugasan — TC16-20 */
    public function test_ts16_11(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_20_RollbackDisposisiTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS16-12 [Exception] Pengiriman ganda atau bersamaan — TC16-21, TC16-22 */
    public function test_ts16_12(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI16\TC16_21_KirimDuaKaliTest::class);
            $this->executeTc(\Tests\Browser\PBI16\TC16_22_PenugasanBersamaanTest::class);
        } finally {
            $this->closeAll();
        }
    }
}

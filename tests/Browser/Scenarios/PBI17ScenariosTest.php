<?php

namespace Tests\Browser\Scenarios;

use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/** PBI-17 (IFD-18) — 18 skenario, 30 test case. */
class PBI17ScenariosTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    /** TS17-01 [Normal] Daftar petugas dan keadaan kosong — TC17-01, TC17-06 */
    public function test_ts17_01(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_01_DaftarPetugasTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_06_DaftarKosongTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-02 [Normal & Exception] Cari, filter dan reset — TC17-02, TC17-03, TC17-04, TC17-05 */
    public function test_ts17_02(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_02_CariNamaEmailTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_03_CariNihilTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_04_FilterStatusTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_05_KombinasiDanResetTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-03 [Normal & Exception] Tambah akun petugas — TC17-07, TC17-08 */
    public function test_ts17_03(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_07_TambahPetugasTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_08_InputWajibTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-04 [Normal & Exception] Format dan keunikan email — TC17-09, TC17-10, TC17-11 */
    public function test_ts17_04(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_09_FormatEmailTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_10_EmailDuplikatTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_11_EmailSendiriTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-05 [Normal & Exception] Validasi nomor telepon — TC17-12 */
    public function test_ts17_05(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_12_NomorTeleponTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-06 [Exception] Kata sandi dan konfirmasi — TC17-13 */
    public function test_ts17_06(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_13_KataSandiAwalTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-07 [Normal] Edit identitas tanpa mengubah tugas — TC17-14 */
    public function test_ts17_07(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_14_EditIdentitasTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-08 [Normal & Exception] Penonaktifan dan riwayat tugas — TC17-15, TC17-16, TC17-17 */
    public function test_ts17_08(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_15_NonaktifkanPetugasTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_16_TolakTugasAktifTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_17_RiwayatSelesaiTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-09 [Normal] Aktivasi kembali — TC17-18 */
    public function test_ts17_09(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_18_AktifkanKembaliTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-10 [Exception] Login dan sesi petugas nonaktif — TC17-19, TC17-20 */
    public function test_ts17_10(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_19_LoginNonaktifTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_20_SesiLamaTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-11 [Normal & Exception] Penugasan hanya untuk petugas aktif — TC17-21 */
    public function test_ts17_11(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_21_DisposisiAktifSajaTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-12 [Normal] Pembatalan perubahan — TC17-22 */
    public function test_ts17_12(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_22_BatalPerubahanTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-13 [Exception] Hak akses dan target petugas — TC17-23, TC17-24, TC17-25 */
    public function test_ts17_13(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_23_AksesNonAdminTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_24_AksesTamuTest::class);
            $this->executeTc(\Tests\Browser\PBI17\TC17_25_TargetTidakValidTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-14 [Exception] Manipulasi field — TC17-26 */
    public function test_ts17_14(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_26_ManipulasiFieldTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-15 [Exception] Rollback pengelolaan akun — TC17-27 */
    public function test_ts17_15(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_27_RollbackPetugasTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-16 [Normal] Kerahasiaan kata sandi — TC17-28 */
    public function test_ts17_16(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_28_RahasiaKataSandiTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-17 [Exception] Penonaktifan bersamaan dengan disposisi — TC17-29 */
    public function test_ts17_17(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_29_PenugasanBersamaanTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS17-18 [Normal] Status berulang — TC17-30 */
    public function test_ts17_18(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI17\TC17_30_StatusBerulangTest::class);
        } finally {
            $this->closeAll();
        }
    }
}

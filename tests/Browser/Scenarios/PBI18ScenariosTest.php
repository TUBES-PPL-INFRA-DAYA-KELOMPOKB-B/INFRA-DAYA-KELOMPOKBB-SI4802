<?php

namespace Tests\Browser\Scenarios;

use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/** PBI-18 (IFD-17) — 15 skenario, 26 test case. */
class PBI18ScenariosTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    /** TS18-01 [Normal] Daftar disposisi dan keadaan kosong — TC18-01, TC18-05 */
    public function test_ts18_01(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_01_DaftarSuratTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_05_DaftarKosongTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-02 [Normal & Exception] Pencarian dan reset — TC18-02, TC18-03, TC18-04 */
    public function test_ts18_02(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_02_CariTiketPetugasTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_03_PencarianNihilTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_04_ResetPencarianTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-03 [Normal] Pratinjau dan relasi surat — TC18-06, TC18-07 */
    public function test_ts18_03(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_06_PratinjauSuratTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_07_RelasiTidakTertukarTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-04 [Normal] Unduh PDF dan konsistensi nomor — TC18-08, TC18-09 */
    public function test_ts18_04(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_08_UnduhPdfTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_09_NomorKonsistenTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-05 [Normal] Tanggal disposisi dan waktu dokumen — TC18-10 */
    public function test_ts18_05(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_10_TanggalDokumenTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-06 [Normal] Kesesuaian PDF dengan pratinjau — TC18-11 */
    public function test_ts18_06(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_11_IsiPdfPratinjauTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-07 [Normal] Instruksi beberapa halaman — TC18-12 */
    public function test_ts18_07(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_12_InstruksiPanjangTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-08 [Normal] Buka dan batalkan cetak — TC18-13, TC18-14 */
    public function test_ts18_08(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_13_BukaCetakTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_14_BatalCetakTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-09 [Exception] Otorisasi dokumen — TC18-15, TC18-16 */
    public function test_ts18_09(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_15_AksesNonAdminTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_16_AksesTamuTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-10 [Exception] ID dan kelengkapan data — TC18-17, TC18-18, TC18-19 */
    public function test_ts18_10(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_17_IdTidakAdaTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_18_DataTidakLengkapTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_19_RelasiHilangTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-11 [Normal & Exception] Gangguan PDF dan coba lagi — TC18-20, TC18-21 */
    public function test_ts18_11(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_20_GangguanPdfTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_21_CobaLagiPdfTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-12 [Exception] Keamanan teks instruksi — TC18-22 */
    public function test_ts18_12(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_22_TeksAmanTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-13 [Normal] Surat historis — TC18-23 */
    public function test_ts18_13(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_23_SuratHistorisTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-14 [Normal] Keutuhan data dan kerahasiaan — TC18-24, TC18-25 */
    public function test_ts18_14(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_24_DataTetapTest::class);
            $this->executeTc(\Tests\Browser\PBI18\TC18_25_KredensialTersembunyiTest::class);
        } finally {
            $this->closeAll();
        }
    }

    /** TS18-15 [Exception] Batas konfirmasi cetak fisik — TC18-26 */
    public function test_ts18_15(): void
    {
        try {
            $this->executeTc(\Tests\Browser\PBI18\TC18_26_TanpaKlaimCetakTest::class);
        } finally {
            $this->closeAll();
        }
    }
}

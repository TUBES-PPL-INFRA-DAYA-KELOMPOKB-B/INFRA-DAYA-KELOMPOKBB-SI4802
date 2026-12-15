<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-21 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Coba Lagi Pdf.
 * Input: Gangguan PDF dan coba lagi (fixture unik per TC).
 * Expected Output: Setelah gangguan dihapus, unduhan ulang berhasil tanpa transaksi baru.
 */
class TC18_21_CobaLagiPdfTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_21_coba_lagi_pdf(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $b->visit($list)->assertSee($no);
            $failed = $this->pdfFault();
            $this->assertFalse($failed->isSuccessful());
            $this->pdf();
            $this->assertSame(1,$this->countTasks());
            $this->assertSame($no,$d->fresh()->nomor_surat_tugas);
        };
    }
}

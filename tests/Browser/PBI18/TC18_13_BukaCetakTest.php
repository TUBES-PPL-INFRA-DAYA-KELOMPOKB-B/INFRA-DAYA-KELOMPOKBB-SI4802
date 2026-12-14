<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-13 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Buka Cetak.
 * Input: Buka dan batalkan cetak (fixture unik per TC).
 * Expected Output: Halaman cetak memiliki gaya khusus cetak dan meminta window.print.
 */
class TC18_13_BukaCetakTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_13_buka_cetak(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $detail = $url.'/'.$d->id;
            $b->visit($detail)->assertSee($no);
            $this->printPreview($b,$detail);
        };
    }
}

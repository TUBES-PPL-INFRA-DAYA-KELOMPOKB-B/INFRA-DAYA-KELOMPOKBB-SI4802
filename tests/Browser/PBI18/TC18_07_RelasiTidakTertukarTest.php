<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-07 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Relasi Tidak Tertukar.
 * Input: Pratinjau dan relasi surat (fixture unik per TC).
 * Expected Output: Setiap pratinjau menggunakan laporan dan instruksi sendiri.
 */
class TC18_07_RelasiTidakTertukarTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_07_relasi_tidak_tertukar(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $l = $this->laporan;
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $detail = $url.'/'.$d->id;
            $row = $this->report();
            $other = $this->assign($row);
            $other->update(['catatan_instruksi'=>'Periksa titik kedua']);
            $b->visit($detail)->assertSee($no)->assertSee($l->judul)->assertDontSee($other->catatan_instruksi)->visit($url.'/'.$other->id)->assertSee($row->judul)->assertSee($other->catatan_instruksi)->assertDontSee($no);
        };
    }
}

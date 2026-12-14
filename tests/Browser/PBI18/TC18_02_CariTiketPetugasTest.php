<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-02 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Cari Tiket Petugas.
 * Input: Pencarian dan reset (fixture unik per TC).
 * Expected Output: Pencarian tiket dan nama petugas mengembalikan surat terkait saja.
 */
class TC18_02_CariTiketPetugasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_02_cari_tiket_petugas(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $l = $this->laporan;
            $p = $this->petugas;
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $other = $this->assign($this->report());
            $other->update(['petugas_id'=>$this->nonaktif->id]);
            foreach ([$l->nomor_tiket,$p->name] as $term) {
                $b->visit($url.'?search='.urlencode($term))->assertSee($no)->assertDontSee($other->nomor_surat_tugas);
            }
        };
    }
}

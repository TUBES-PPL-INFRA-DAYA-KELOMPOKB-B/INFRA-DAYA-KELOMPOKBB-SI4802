<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-21 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Disposisi Aktif Saja.
 * Input: Penugasan hanya untuk petugas aktif (fixture unik per TC).
 * Expected Output: Petugas nonaktif tidak bisa dipilih ataupun ditugaskan langsung.
 */
class TC17_21_DisposisiAktifSajaTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_21_disposisi_aktif_saja(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $l = $this->laporan;
            $p = $this->petugas;
            $off = $this->nonaktif;
            $b->visit('/admin/disposisi/create?laporan_id='.$l->id)->assertSelectHasOption('@select-petugas-id',(string)$p->id)->assertSelectMissingOption('@select-petugas-id',(string)$off->id);
            $this->rejectTask(['petugas_id'=>$off->id],'petugas_id');
        };
    }
}

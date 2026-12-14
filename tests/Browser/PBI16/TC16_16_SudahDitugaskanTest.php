<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-16 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Sudah Ditugaskan.
 * Input: Laporan tidak memenuhi syarat (fixture unik per TC).
 * Expected Output: Penugasan lama tetap utuh setelah duplikasi ditolak.
 */
class TC16_16_SudahDitugaskanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_16_sudah_ditugaskan(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $old = $this->assign()->refresh();
            $this->rejectTask(['catatan_instruksi'=>'Tugas lain'],'laporan_id');
            $this->assertSame($old->getAttributes(),$old->fresh()->getAttributes());
        };
    }
}

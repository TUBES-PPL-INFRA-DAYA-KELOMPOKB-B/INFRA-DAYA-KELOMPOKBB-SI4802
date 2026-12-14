<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-23 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Status Berubah.
 * Input: Laporan tidak memenuhi syarat (fixture unik per TC).
 * Expected Output: Status menjadi ditolak saat form terbuka. Simpan ditolak.
 */
class TC16_23_StatusBerubahTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_23_status_berubah(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($form)->assertSee($l->judul);
            $l->update(['status'=>'ditolak']);
            $this->rejectTask([],'laporan_id');
            $this->assertSame('ditolak',$l->fresh()->status);
        };
    }
}

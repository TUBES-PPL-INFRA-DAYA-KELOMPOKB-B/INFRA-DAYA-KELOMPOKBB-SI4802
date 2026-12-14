<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-14 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Status Tidak Layak.
 * Input: Laporan tidak memenuhi syarat (fixture unik per TC).
 * Expected Output: Menunggu verifikasi, ditolak dan selesai tetap tidak berubah.
 */
class TC16_14_StatusTidakLayakTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_14_status_tidak_layak(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            foreach (['menunggu_verifikasi','ditolak','selesai'] as $status) {
                $row = $this->report($status);
                $this->rejectTask(['laporan_id'=>$row->id],'laporan_id');
                $this->assertSame($status,$row->fresh()->status);
                $this->assertFalse($row->disposisi()->exists());
            }
        };
    }
}

<?php

namespace Tests\Browser\PBI16;

use App\Models\RiwayatStatus;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-20 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Rollback Disposisi.
 * Input: Rollback penugasan (fixture unik per TC).
 * Expected Output: Gangguan saat menulis riwayat membatalkan penugasan dan riwayat.
 */
class TC16_20_RollbackDisposisiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_20_rollback_disposisi(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $before = RiwayatStatus::where('laporan_id',$l->id)->count();
            $this->rollbackCheck(RiwayatStatus::class,fn () => $this->assign());
            $this->assertSame(0,$this->countTasks());
            $this->assertSame($before,RiwayatStatus::where('laporan_id',$l->id)->count());
        };
    }
}

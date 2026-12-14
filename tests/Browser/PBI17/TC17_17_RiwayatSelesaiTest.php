<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-17 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Riwayat Selesai.
 * Input: Penonaktifan dan riwayat tugas (fixture unik per TC).
 * Expected Output: Penonaktifan setelah tugas selesai menjaga riwayat.
 */
class TC17_17_RiwayatSelesaiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_17_riwayat_selesai(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $p = $this->petugas;
            $task = $this->assign();
            $task->update(['status_penugasan'=>'selesai']);
            $this->toggle($b,$p);
            $b->waitForTextIn('@status-badge-'.$p->id,'Nonaktif');
            $this->assertFalse((bool)$p->fresh()->is_active);
            $this->assertSame('selesai',$task->fresh()->status_penugasan);
            $this->assertEquals($p->id,$task->fresh()->petugas_id);
        };
    }
}

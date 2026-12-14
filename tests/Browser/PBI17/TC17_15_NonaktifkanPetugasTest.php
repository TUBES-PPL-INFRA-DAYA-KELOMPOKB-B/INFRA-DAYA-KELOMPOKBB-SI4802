<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-15 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Nonaktifkan Petugas.
 * Input: Penonaktifan dan riwayat tugas (fixture unik per TC).
 * Expected Output: Konfirmasi menonaktifkan akun tanpa tugas.
 */
class TC17_15_NonaktifkanPetugasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_15_nonaktifkan_petugas(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $p = $this->petugas;
            $this->toggle($b,$p);
            $b->waitForTextIn('@status-badge-'.$p->id,'Nonaktif');
            $this->assertFalse((bool)$p->fresh()->is_active);
        };
    }
}

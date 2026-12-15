<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-16 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Tolak Tugas Aktif.
 * Input: Penonaktifan dan riwayat tugas (fixture unik per TC).
 * Expected Output: Petugas dengan tugas terbuka tetap aktif. Tiket penghambat tampil.
 */
class TC17_16_TolakTugasAktifTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_16_tolak_tugas_aktif(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $l = $this->laporan;
            $p = $this->petugas;
            $this->assign();
            $this->toggle($b,$p);
            $b->waitForText('Penonaktifan Ditolak')->assertSee($l->nomor_tiket);
            $this->assertTrue((bool)$p->fresh()->is_active);
        };
    }
}

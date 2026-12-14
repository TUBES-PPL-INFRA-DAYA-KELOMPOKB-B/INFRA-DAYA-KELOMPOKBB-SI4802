<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-28 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Rahasia Kata Sandi.
 * Input: Kerahasiaan kata sandi (fixture unik per TC).
 * Expected Output: Daftar, detail dan edit tidak mengandung password maupun hash.
 */
class TC17_28_RahasiaKataSandiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_28_rahasia_kata_sandi(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$p->id;
            foreach ([$list,$detail,$detail.'/edit'] as $page) {
                $b->visit($page)->assertSourceHas($p->email)->assertSourceMissing(self::PASS)->assertSourceMissing($p->password);
            }
        };
    }
}

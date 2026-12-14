<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-02 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Cari Nama Email.
 * Input: Cari, filter dan reset (fixture unik per TC).
 * Expected Output: Nama dan email menemukan petugas yang benar.
 */
class TC17_02_CariNamaEmailTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_02_cari_nama_email(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $off = $this->nonaktif;
            foreach ([$p->name,$p->email] as $term) {
                $b->visit($url)->type('@input-search',$term)->press('@btn-filter')->assertSee($p->name)->assertDontSee($off->name);
            }
        };
    }
}

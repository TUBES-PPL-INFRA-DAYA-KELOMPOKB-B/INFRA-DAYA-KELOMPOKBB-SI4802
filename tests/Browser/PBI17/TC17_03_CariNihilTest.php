<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-03 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Cari Nihil.
 * Input: Cari, filter dan reset (fixture unik per TC).
 * Expected Output: Kata kunci asing memberi pesan kosong.
 */
class TC17_03_CariNihilTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_03_cari_nihil(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $b->visit($url.'?search=nihil'.$this->tag)->assertSee('Petugas tidak ditemukan')->assertDontSee($p->name);
        };
    }
}

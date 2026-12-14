<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-01 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Daftar Petugas.
 * Input: Daftar petugas dan keadaan kosong (fixture unik per TC).
 * Expected Output: Daftar menampilkan identitas dan status dua petugas, tanpa role lain.
 */
class TC17_01_DaftarPetugasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_01_daftar_petugas(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $off = $this->nonaktif;
            $list = $url.'?search='.$this->tag;
            $b->visit($list)->assertSee($p->name)->assertSee($p->email)->assertSee($p->phone)->assertSeeIn('@status-badge-'.$p->id,'Aktif')->assertSeeIn('@status-badge-'.$off->id,'Nonaktif')->assertDontSee($this->warga->email)->assertDontSee($this->pimpinan->email);
        };
    }
}

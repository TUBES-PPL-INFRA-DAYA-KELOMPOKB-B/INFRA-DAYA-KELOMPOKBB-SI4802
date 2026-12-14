<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-03 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Pencarian Nihil.
 * Input: Pencarian dan reset (fixture unik per TC).
 * Expected Output: Pencarian nihil memberi informasi tanpa dokumen lain.
 */
class TC18_03_PencarianNihilTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_03_pencarian_nihil(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $b->visit($url.'?search=nihil'.$this->tag)->assertSee('Disposisi tidak ditemukan')->assertDontSee($no);
        };
    }
}

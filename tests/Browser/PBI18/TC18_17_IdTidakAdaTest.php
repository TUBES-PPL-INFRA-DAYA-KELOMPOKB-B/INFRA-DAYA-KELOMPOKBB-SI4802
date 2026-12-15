<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-17 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Id Tidak Ada.
 * Input: ID dan kelengkapan data (fixture unik per TC).
 * Expected Output: ID tidak tersedia memberi 404 tanpa menampilkan surat lain.
 */
class TC18_17_IdTidakAdaTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_17_id_tidak_ada(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $b->visit($list)->assertSee($no);
            foreach (['','/pdf','/cetak'] as $suffix) {
                $this->actingAs($this->admin)->get($url.'/2147483647'.$suffix)->assertNotFound()->assertDontSee($no);
            }
        };
    }
}

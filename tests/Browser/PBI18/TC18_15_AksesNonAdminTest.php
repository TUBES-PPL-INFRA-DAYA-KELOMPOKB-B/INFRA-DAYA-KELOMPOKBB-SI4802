<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-15 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Akses Non Admin.
 * Input: Otorisasi dokumen (fixture unik per TC).
 * Expected Output: Seluruh URL surat ditolak untuk warga, petugas dan pimpinan.
 */
class TC18_15_AksesNonAdminTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_15_akses_non_admin(): void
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
            $detail = $url.'/'.$d->id;
            $routes = [['GET',$url],['GET',$detail],['GET',$detail.'/pdf'],['GET',$detail.'/cetak']];
            $b->visit($list)->assertSee($no);
            $this->access($routes,false);
        };
    }
}

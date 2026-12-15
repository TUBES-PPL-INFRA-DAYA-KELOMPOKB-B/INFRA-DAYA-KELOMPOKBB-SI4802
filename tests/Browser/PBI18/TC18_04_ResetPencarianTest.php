<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-04 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Reset Pencarian.
 * Input: Pencarian dan reset (fixture unik per TC).
 * Expected Output: Daftar awal muncul kembali saat pencarian dikosongkan.
 */
class TC18_04_ResetPencarianTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_04_reset_pencarian(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $l = $this->laporan;
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $other = $this->assign($this->report());
            $b->visit($url.'?search='.$l->nomor_tiket)->assertDontSee($other->nomor_surat_tugas)->visit($url)->assertSee($no)->assertSee($other->nomor_surat_tugas);
        };
    }
}

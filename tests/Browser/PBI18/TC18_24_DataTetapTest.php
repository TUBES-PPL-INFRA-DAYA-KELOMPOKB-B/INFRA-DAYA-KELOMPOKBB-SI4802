<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-24 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Data Tetap.
 * Input: Keutuhan data dan kerahasiaan (fixture unik per TC).
 * Expected Output: Pratinjau, unduh dan cetak tidak mengubah laporan atau disposisi.
 */
class TC18_24_DataTetapTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_24_data_tetap(): void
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
            $detail = $url.'/'.$d->id;
            $before = [$l->fresh()->getAttributes(),$d->fresh()->getAttributes()];
            $b->visit($detail)->assertSee($no);
            $this->pdf();
            $this->get($detail.'/cetak')->assertOk();
            $this->assertSame($before,[$l->fresh()->getAttributes(),$d->fresh()->getAttributes()]);
            $this->assertSame(1,$this->countTasks());
        };
    }
}

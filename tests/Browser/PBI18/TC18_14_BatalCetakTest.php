<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-14 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Batal Cetak.
 * Input: Buka dan batalkan cetak (fixture unik per TC).
 * Expected Output: Simulasi menutup dialog tanpa mencetak mempertahankan data.
 */
class TC18_14_BatalCetakTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_14_batal_cetak(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $detail = $url.'/'.$d->id;
            $before = $d->fresh()->getAttributes();
            $b->visit($detail)->assertSee($no);
            $this->printPreview($b,$detail);
            $b->refresh()->assertSee($no);
            $this->assertSame($before,$d->fresh()->getAttributes());
        };
    }
}

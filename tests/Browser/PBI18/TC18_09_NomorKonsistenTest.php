<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-09 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Nomor Konsisten.
 * Input: Unduh PDF dan konsistensi nomor (fixture unik per TC).
 * Expected Output: Pratinjau dan dua unduhan memakai nomor yang sama.
 */
class TC18_09_NomorKonsistenTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_09_nomor_konsisten(): void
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
            $b->visit($detail)->assertSee($no);
            foreach ([1,2] as $attempt) {
                $this->assertStringContainsString($no,$this->pdfText());
            }
            $this->assertSame($no,$d->fresh()->nomor_surat_tugas);
            $this->assertSame(1,$this->countTasks());
        };
    }
}

<?php

namespace Tests\Browser\PBI18;

use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-19 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Relasi Hilang.
 * Input: ID dan kelengkapan data (fixture unik per TC).
 * Expected Output: Laporan atau petugas hilang tidak boleh menghasilkan surat atau error internal.
 */
class TC18_19_RelasiHilangTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_19_relasi_hilang(): void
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
            $b->visit($list)->assertSee($no);
            foreach ([LaporanKerusakan::class,User::class] as $model) {
                $this->hiddenRows($model, function () use ($detail) {
                    foreach (['','/pdf'] as $suffix) {
                        $response = $this->get($detail.$suffix);
                        $this->assertContains($response->status(),[302,404,422]);
                        $this->assertStringNotContainsString('%PDF-',$response->getContent());
                    }
                });
            }
        };
    }
}

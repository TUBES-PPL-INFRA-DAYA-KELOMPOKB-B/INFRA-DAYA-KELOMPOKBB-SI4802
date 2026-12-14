<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-23 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Surat Historis.
 * Input: Surat historis (fixture unik per TC).
 * Expected Output: Petugas nonaktif tetap tercantum pada dokumen historis.
 */
class TC18_23_SuratHistorisTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_23_surat_historis(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $p = $this->petugas;
            $d = $this->surat;
            $detail = $url.'/'.$d->id;
            $d->update(['status_penugasan'=>'selesai']);
            $p->update(['is_active'=>false]);
            $b->visit($detail)->assertSee($p->name)->assertSee('Surat Tugas Historis');
            $this->actingAs($this->admin)->get($detail.'/cetak')->assertOk()->assertSee($p->name);
            $this->assertStringContainsString($p->name,$this->pdfText());
        };
    }
}

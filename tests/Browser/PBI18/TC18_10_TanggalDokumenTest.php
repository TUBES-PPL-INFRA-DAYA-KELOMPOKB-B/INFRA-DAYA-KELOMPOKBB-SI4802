<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-10 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Tanggal Dokumen.
 * Input: Tanggal disposisi dan waktu dokumen (fixture unik per TC).
 * Expected Output: Tanggal penugasan lama dibedakan dari waktu pembuatan hari ini.
 */
class TC18_10_TanggalDokumenTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_10_tanggal_dokumen(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $detail = $url.'/'.$d->id;
            $old = now()->subDays(9);
            $d->update(['tanggal_disposisi'=>$old]);
            $b->visit($detail)->assertSee($old->translatedFormat('d F Y'))->assertSee('Waktu Pembuatan Dokumen:')->assertSee(now()->translatedFormat('d F Y'));
        };
    }
}

<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-26 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Tanpa Klaim Cetak.
 * Input: Batas konfirmasi cetak fisik (fixture unik per TC).
 * Expected Output: Tidak ada klaim sukses cetak fisik tanpa bukti printer.
 */
class TC18_26_TanpaKlaimCetakTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_26_tanpa_klaim_cetak(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $detail = $url.'/'.$d->id;
            $b->visit($detail)->assertDontSee('Cetak fisik berhasil');
            $this->actingAs($this->admin)->get($detail.'/cetak')->assertOk()->assertDontSee('Printer berhasil mencetak')->assertDontSee('Cetak fisik berhasil');
        };
    }
}

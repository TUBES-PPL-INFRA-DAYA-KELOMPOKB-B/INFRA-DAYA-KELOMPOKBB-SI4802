<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-01 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Daftar Surat.
 * Input: Daftar disposisi dan keadaan kosong (fixture unik per TC).
 * Expected Output: Dua disposisi menampilkan nomor, tiket, petugas, tanggal, status dan tautan detail.
 */
class TC18_01_DaftarSuratTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_01_daftar_surat(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $l = $this->laporan;
            $p = $this->petugas;
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$d->id;
            $other = $this->assign($this->report());
            $b->visit($list)->assertSee($other->nomor_surat_tugas)->assertSee($no)->assertSee($l->nomor_tiket)->assertSee($p->name)->assertSee($d->tanggal_disposisi->translatedFormat('d M Y'))->assertSee('DITUGASKAN',true)->assertSourceHas($detail);
        };
    }
}

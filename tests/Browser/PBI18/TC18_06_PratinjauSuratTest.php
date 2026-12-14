<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-06 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Pratinjau Surat.
 * Input: Pratinjau dan relasi surat (fixture unik per TC).
 * Expected Output: Pratinjau memuat identitas, lokasi, kategori, prioritas dan instruksi.
 */
class TC18_06_PratinjauSuratTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_06_pratinjau_surat(): void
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
            $detail = $url.'/'.$d->id;
            $b->visit($detail);
            foreach ([$no,$d->tanggal_disposisi->translatedFormat('d F Y'),$p->name,$l->nomor_tiket,$l->judul,$l->kategori->nama_kategori,$l->kelurahan->nama_kelurahan,$l->kelurahan->kecamatan->nama_kecamatan,ucfirst($l->prioritas),$d->catatan_instruksi] as $value) {
                $b->assertSee($value,true);
            }
            $b->assertSourceHas((string)$l->latitude)->assertSourceHas((string)$l->longitude);
        };
    }
}

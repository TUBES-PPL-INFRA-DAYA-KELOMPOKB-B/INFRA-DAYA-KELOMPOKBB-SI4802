<?php

namespace Tests\Browser\PBI18;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-11 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Isi Pdf Pratinjau.
 * Input: Kesesuaian PDF dengan pratinjau (fixture unik per TC).
 * Expected Output: Konten bisnis pratinjau sesuai dengan teks PDF.
 */
class TC18_11_IsiPdfPratinjauTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_11_isi_pdf_pratinjau(): void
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
            $text = preg_replace('/\s+/u',' ',$this->pdfText());
            foreach ([$no,$l->nomor_tiket,$l->judul,$p->name,$d->catatan_instruksi,$l->kategori->nama_kategori,$l->kelurahan->nama_kelurahan,$d->tanggal_disposisi->translatedFormat('d F Y')] as $value) {
                $b->assertSee($value,true);
                $this->assertStringContainsStringIgnoringCase($value,$text);
            }
        };
    }
}

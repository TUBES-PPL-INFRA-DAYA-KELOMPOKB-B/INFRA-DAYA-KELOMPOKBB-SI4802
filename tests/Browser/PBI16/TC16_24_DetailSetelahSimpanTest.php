<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-24 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Detail Setelah Simpan.
 * Input: Terbitkan dan periksa disposisi (fixture unik per TC).
 * Expected Output: Detail benar, tiket hilang dari daftar siap dan isi laporan tetap.
 */
class TC16_24_DetailSetelahSimpanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_24_detail_setelah_simpan(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $task = $this->assign();
            $b->visit($url.'/'.$task->id)->assertSee($task->nomor_surat_tugas)->assertSee($task->catatan_instruksi)->visit($url)->assertMissing('@btn-buat-disposisi-'.$l->id);
            $this->assertSame($l->judul,$l->fresh()->judul);
            $this->assertSame('diproses',$l->fresh()->status);
        };
    }
}

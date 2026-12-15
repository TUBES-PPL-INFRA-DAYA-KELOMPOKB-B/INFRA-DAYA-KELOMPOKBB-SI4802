<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-09 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Terbitkan Disposisi.
 * Input: Terbitkan dan periksa disposisi (fixture unik per TC).
 * Expected Output: Simpan melalui form lalu muat ulang. Tepat satu penugasan tersimpan.
 */
class TC16_09_TerbitkanDisposisiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_09_terbitkan_disposisi(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $p = $this->petugas;
            $b->visit($url.'?search_laporan='.$l->nomor_tiket)->click('@btn-buat-disposisi-'.$l->id)->select('@select-petugas-id',(string)$p->id)->type('@input-catatan-instruksi',$this->payload()['catatan_instruksi']);
            $date = $this->payload()['tenggat_waktu'];
            $b->script("document.querySelector('[name=tenggat_waktu]')?.setAttribute('value','$date')");
            $b->press('@btn-submit-disposisi')->waitForText('berhasil diterbitkan')->refresh()->assertSee($p->name)->assertSee('Ditugaskan')->assertSee($this->payload()['catatan_instruksi']);
            $this->assertSame(1,$this->countTasks());
        };
    }
}

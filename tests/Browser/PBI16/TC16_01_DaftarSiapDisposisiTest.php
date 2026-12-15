<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-01 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Daftar Siap Disposisi.
 * Input: Daftar laporan siap disposisi (fixture unik per TC).
 * Expected Output: Hanya laporan diproses tanpa disposisi yang mempunyai tombol Buat.
 */
class TC16_01_DaftarSiapDisposisiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_01_daftar_siap_disposisi(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $rows = [$this->report('menunggu_verifikasi'), $this->report('ditolak'), $this->report('selesai'), $this->report()];
            $this->assign($rows[3]);
            $b->visit($url.'?search_laporan='.$this->tag)->assertSee($l->nomor_tiket)->assertPresent('@btn-buat-disposisi-'.$l->id);
            foreach ($rows as $row) {
                $b->assertMissing('@btn-buat-disposisi-'.$row->id);
            }
        };
    }
}

<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-13 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Batal Disposisi.
 * Input: Batalkan disposisi (fixture unik per TC).
 * Expected Output: Batal kembali ke daftar tanpa penugasan.
 */
class TC16_13_BatalDisposisiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_13_batal_disposisi(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($form)->type('@input-catatan-instruksi','Batal')->click('@btn-batal-disposisi')->assertPathIs($url)->assertPresent('@btn-buat-disposisi-'.$l->id);
            $this->assertSame(0,$this->countTasks());
        };
    }
}

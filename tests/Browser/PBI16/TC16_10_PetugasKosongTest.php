<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-10 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Petugas Kosong.
 * Input: Petugas tidak tersedia atau tidak valid (fixture unik per TC).
 * Expected Output: Pengiriman tanpa petugas ditolak.
 */
class TC16_10_PetugasKosongTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_10_petugas_kosong(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($form)->assertPresent('@select-petugas-id');
            $this->rejectTask(['petugas_id'=>''],'petugas_id');
        };
    }
}

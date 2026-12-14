<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-11 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Petugas Tidak Valid.
 * Input: Petugas tidak tersedia atau tidak valid (fixture unik per TC).
 * Expected Output: ID hilang, beda role dan nonaktif ditolak.
 */
class TC16_11_PetugasTidakValidTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_11_petugas_tidak_valid(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            foreach ([2147483647,$this->warga->id,$this->admin->id,$this->pimpinan->id,$this->nonaktif->id] as $id) {
                $this->rejectTask(['petugas_id'=>$id],'petugas_id');
            }
        };
    }
}

<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-07 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Pilihan Petugas Aktif.
 * Input: Ringkasan laporan dan pilihan petugas (fixture unik per TC).
 * Expected Output: Pilihan hanya memuat petugas aktif.
 */
class TC16_07_PilihanPetugasAktifTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_07_pilihan_petugas_aktif(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $p = $this->petugas;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($form)->assertSelectHasOption('@select-petugas-id',(string)$p->id);
            foreach ([$this->nonaktif,$this->admin,$this->warga,$this->pimpinan] as $user) {
                $b->assertSelectMissingOption('@select-petugas-id',(string)$user->id);
            }
        };
    }
}

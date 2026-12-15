<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-06 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Detail Laporan.
 * Input: Ringkasan laporan dan pilihan petugas (fixture unik per TC).
 * Expected Output: Ringkasan menampilkan laporan terpilih, foto, prioritas dan koordinat tanpa input judul.
 */
class TC16_06_DetailLaporanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_06_detail_laporan(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($form)->assertSee($l->judul)->assertSee($l->deskripsi_kondisi)->assertSee('Tinggi')->assertSourceHas($l->foto_bukti_sebelum)->assertSourceHas((string)$l->latitude)->assertSourceHas((string)$l->longitude)->assertMissing('input[name="judul"]:enabled:not([readonly])');
        };
    }
}

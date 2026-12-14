<?php

namespace Tests\Browser\PBI16;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-08 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Tanpa Petugas Aktif.
 * Input: Petugas tidak tersedia atau tidak valid (fixture unik per TC).
 * Expected Output: Form tanpa petugas aktif memberi informasi dan tidak membuat tugas.
 */
class TC16_08_TanpaPetugasAktifTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_08_tanpa_petugas_aktif(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $form = $url.'/create?laporan_id='.$l->id;
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $this->hiddenRows(User::class, function () use ($form) {
                $response = $this->get($form)->assertOk()->assertViewHas('petugasList',fn ($rows) => $rows->isEmpty());
                $this->assertMatchesRegularExpression('/(?:belum|tidak|kosong)[^.<]{0,60}petugas|petugas[^.<]{0,60}(?:belum|tidak|kosong)/i',strip_tags($response->getContent()));
            });
            $this->rejectTask(['petugas_id'=>null],'petugas_id');
        };
    }
}

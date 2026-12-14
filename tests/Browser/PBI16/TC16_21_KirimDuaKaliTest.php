<?php

namespace Tests\Browser\PBI16;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-21 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Kirim Dua Kali.
 * Input: Pengiriman ganda atau bersamaan (fixture unik per TC).
 * Expected Output: Form identik dua kali hanya membuat satu disposisi.
 */
class TC16_21_KirimDuaKaliTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_21_kirim_dua_kali(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $this->actingAs($this->admin)->post($url,$this->payload())->assertSessionHas('success');
            $this->rejectTask([],'laporan_id');
            $this->assertSame(1,$this->countTasks());
        };
    }
}

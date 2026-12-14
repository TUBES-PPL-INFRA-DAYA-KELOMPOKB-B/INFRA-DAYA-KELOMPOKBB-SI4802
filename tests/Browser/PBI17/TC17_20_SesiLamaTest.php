<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-20 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Sesi Lama.
 * Input: Login dan sesi petugas nonaktif (fixture unik per TC).
 * Expected Output: Sesi petugas kehilangan akses setelah dinonaktifkan.
 */
class TC17_20_SesiLamaTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_20_sesi_lama(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $p = $this->petugas;
            $path = route('petugas.tugas.index',[],false);
            $b->loginAs($p)->visit($path)->assertPathIs($path);
            $p->update(['is_active'=>false]);
            $b->visit($path)->assertPathIs('/login');
        };
    }
}

<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-19 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Login Nonaktif.
 * Input: Login dan sesi petugas nonaktif (fixture unik per TC).
 * Expected Output: Login akun nonaktif ditolak.
 */
class TC17_19_LoginNonaktifTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_19_login_nonaktif(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $off = $this->nonaktif;
            $b->visit('/login')->assertPathIs('/login');
            $this->post('/login',['email'=>$off->email,'password'=>self::PASS])->assertSessionHasErrors('email');
            $this->assertGuest();
        };
    }
}

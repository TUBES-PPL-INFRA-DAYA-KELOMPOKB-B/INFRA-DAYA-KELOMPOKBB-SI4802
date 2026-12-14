<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-13 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Kata Sandi Awal.
 * Input: Kata sandi dan konfirmasi (fixture unik per TC).
 * Expected Output: Kata sandi pendek atau konfirmasi berbeda ditolak.
 */
class TC17_13_KataSandiAwalTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_13_kata_sandi_awal(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $list = $url.'?search='.$this->tag;
            $b->visit($list)->assertSee($p->name);
            foreach ([['password'=>'abc','password_confirmation'=>'abc'],['password_confirmation'=>'Lain123!']] as $bad) {
                session()->forget('errors');
                $this->actingAs($this->admin)->post($url,$bad+$this->registration())->assertSessionHasErrors('password');
            }
            $this->assertFalse(User::where('email',$this->newEmail)->exists());
        };
    }
}

<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-10 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Email Duplikat.
 * Input: Format dan keunikan email (fixture unik per TC).
 * Expected Output: Email milik pengguna lain ditolak.
 */
class TC17_10_EmailDuplikatTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_10_email_duplikat(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $off = $this->nonaktif;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$p->id;
            $b->visit($list)->assertSee($p->name);
            $data = ['email'=>$off->email]+$this->registration();
            $this->actingAs($this->admin)->post($url,$data)->assertSessionHasErrors('email');
            session()->forget('errors');
            $this->put($detail,$data)->assertSessionHasErrors('email');
            $this->assertSame(1,User::where('email',$off->email)->count());
        };
    }
}

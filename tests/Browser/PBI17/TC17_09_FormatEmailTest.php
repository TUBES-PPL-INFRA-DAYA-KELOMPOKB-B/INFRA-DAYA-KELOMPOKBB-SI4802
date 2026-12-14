<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-09 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Format Email.
 * Input: Format dan keunikan email (fixture unik per TC).
 * Expected Output: Email salah ditolak saat tambah dan edit.
 */
class TC17_09_FormatEmailTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_09_format_email(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$p->id;
            $b->visit($list)->assertSee($p->name);
            $data = ['email'=>'email-salah']+$this->registration();
            $this->actingAs($this->admin)->post($url,$data)->assertSessionHasErrors('email');
            session()->forget('errors');
            $this->put($detail,$data)->assertSessionHasErrors('email');
            $this->assertSame($p->email,$p->fresh()->email);
        };
    }
}

<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-08 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Input Wajib.
 * Input: Tambah akun petugas (fixture unik per TC).
 * Expected Output: Kolom kosong atau spasi tidak membuat akun.
 */
class TC17_08_InputWajibTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_08_input_wajib(): void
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
            $this->actingAs($this->admin)->post($url,[])->assertSessionHasErrors(['name','email','phone','password','password_confirmation']);
            $this->post($url,['name'=>'   ']+$this->registration())->assertSessionHasErrors('name');
            $this->assertFalse(User::where('email',$this->newEmail)->exists());
        };
    }
}

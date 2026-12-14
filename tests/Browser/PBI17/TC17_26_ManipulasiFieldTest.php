<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-26 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Manipulasi Field.
 * Input: Manipulasi field (fixture unik per TC).
 * Expected Output: Edit identitas mengabaikan role, status dan password kiriman.
 */
class TC17_26_ManipulasiFieldTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_26_manipulasi_field(): void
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
            $data = $this->identity();
            $this->actingAs($this->admin)->put($detail,$data+['role'=>'admin','is_active'=>0,'password'=>'ContohBaru123!'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users',$data+['id'=>$p->id,'role'=>'petugas','is_active'=>1,'password'=>$p->password]);
        };
    }
}

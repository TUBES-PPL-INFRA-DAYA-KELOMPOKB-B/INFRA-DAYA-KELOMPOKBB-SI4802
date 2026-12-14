<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-14 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Edit Identitas.
 * Input: Edit identitas tanpa mengubah tugas (fixture unik per TC).
 * Expected Output: Edit nama, email dan telepon mempertahankan role, status, kata sandi dan tugas.
 */
class TC17_14_EditIdentitasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_14_edit_identitas(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $detail = $url.'/'.$p->id;
            $task = $this->assign();
            $data = $this->identity();
            $b->visit($detail)->click('@btn-edit')->type('@input-name',$data['name'])->type('@input-email',$data['email'])->type('@input-phone',$data['phone'])->press('@btn-submit')->waitForText($data['name']);
            $this->assertDatabaseHas('users',$data+['id'=>$p->id,'role'=>'petugas','password'=>$p->password,'is_active'=>1]);
            $this->assertEquals($p->id,$task->fresh()->petugas_id);
        };
    }
}

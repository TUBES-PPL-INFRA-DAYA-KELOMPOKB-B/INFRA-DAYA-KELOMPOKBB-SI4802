<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-30 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Status Berulang.
 * Input: Status berulang (fixture unik per TC).
 * Expected Output: Permintaan status yang sudah berlaku tidak membalik status akun.
 */
class TC17_30_StatusBerulangTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_30_status_berulang(): void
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
            $b->visit($list)->assertSee($p->name);
            foreach ([$p,$off] as $account) {
                $desired = (bool)$account->is_active;
                $this->actingAs($this->admin)->patch($url.'/'.$account->id.'/toggle-status',['is_active'=>(int)$desired])->assertRedirect();
                $this->assertSame($desired,(bool)$account->fresh()->is_active,'AC status berulang: endpoint toggle membalik status yang sudah sesuai.');
            }
        };
    }
}

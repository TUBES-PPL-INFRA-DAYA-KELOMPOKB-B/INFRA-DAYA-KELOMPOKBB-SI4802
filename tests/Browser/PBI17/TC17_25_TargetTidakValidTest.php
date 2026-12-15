<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-25 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Target Tidak Valid.
 * Input: Hak akses dan target petugas (fixture unik per TC).
 * Expected Output: ID hilang dan akun nonpetugas menghasilkan 404.
 */
class TC17_25_TargetTidakValidTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_25_target_tidak_valid(): void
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
            $this->actingAs($this->admin);
            foreach ([$this->admin->id,$this->warga->id,2147483647] as $id) {
                $target = $url.'/'.$id;
                $this->get($target.'/edit')->assertNotFound();
                $this->put($target,$this->identity())->assertNotFound();
                $this->patch($target.'/toggle-status')->assertNotFound();
            }
        };
    }
}

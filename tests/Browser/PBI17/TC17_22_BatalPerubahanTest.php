<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-22 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Batal Perubahan.
 * Input: Pembatalan perubahan (fixture unik per TC).
 * Expected Output: Batal tambah, edit dan konfirmasi status tidak menyimpan data.
 */
class TC17_22_BatalPerubahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_22_batal_perubahan(): void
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
            $b->visit($url.'/create')->type('@input-email',$this->newEmail)->clickLink('Batal')->visit($detail.'/edit')->type('@input-name','Batal')->clickLink('Batal')->visit($list)->click('@btn-toggle-'.$p->id)->waitFor('@btn-confirm-toggle-'.$p->id)->press('Batal');
            $this->assertFalse(User::where('email',$this->newEmail)->exists());
            $this->assertSame($p->name,$p->fresh()->name);
            $this->assertTrue((bool)$p->fresh()->is_active);
        };
    }
}

<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-18 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Aktifkan Kembali.
 * Input: Aktivasi kembali (fixture unik per TC).
 * Expected Output: Aktivasi mengizinkan login dengan akun semula.
 */
class TC17_18_AktifkanKembaliTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_18_aktifkan_kembali(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $off = $this->nonaktif;
            $this->toggle($b,$off);
            $b->waitForTextIn('@status-badge-'.$off->id,'Aktif');
            $this->assertTrue((bool)$off->fresh()->is_active);
            $this->post('/login',['email'=>$off->email,'password'=>self::PASS])->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($off);
        };
    }
}

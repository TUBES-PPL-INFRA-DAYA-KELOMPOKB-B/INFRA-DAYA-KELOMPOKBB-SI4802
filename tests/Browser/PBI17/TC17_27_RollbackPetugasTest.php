<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use App\Services\PetugasService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-27 [Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Rollback Petugas.
 * Input: Rollback pengelolaan akun (fixture unik per TC).
 * Expected Output: Gagal tambah, edit atau ubah status tidak meninggalkan data parsial.
 */
class TC17_27_RollbackPetugasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_27_rollback_petugas(): void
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
            $svc = app(PetugasService::class);
            $old = $p->fresh()->getAttributes();
            foreach ([fn () => $svc->createPetugas($this->registration()),fn () => $svc->updatePetugas($p->fresh(),$this->identity()),fn () => $svc->toggleStatus($p->id),fn () => $svc->toggleStatus($off->id)] as $write) {
                $this->rollbackCheck(User::class,$write);
                $this->assertSame($old,$p->fresh()->getAttributes());
                $this->assertFalse((bool)$off->fresh()->is_active);
                $this->assertFalse(User::where('email',$this->newEmail)->exists());
            }
        };
    }
}

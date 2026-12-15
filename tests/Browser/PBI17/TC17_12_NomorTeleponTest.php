<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-12 [Normal & Exception]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Nomor Telepon.
 * Input: Validasi nomor telepon (fixture unik per TC).
 * Expected Output: Awalan 0 dan + dipertahankan. Huruf dan panjang di luar 8 sampai 15 digit ditolak.
 */
class TC17_12_NomorTeleponTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_12_nomor_telepon(): void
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
            $this->actingAs($this->admin);
            foreach (['08123456','+6281234567890','081234567890123'] as $phone) {
                $this->put($detail,['phone'=>$phone,'email'=>$p->email]+$this->identity())->assertSessionHasNoErrors();
                $this->assertSame($phone,$p->fresh()->phone);
            }
            foreach (['08123abc','1234567','0812345678901234'] as $bad) {
                session()->forget('errors');
                $this->put($detail,['phone'=>$bad,'email'=>$p->email]+$this->identity())->assertSessionHasErrors('phone');
                $this->assertSame($phone,$p->fresh()->phone);
            }
        };
    }
}

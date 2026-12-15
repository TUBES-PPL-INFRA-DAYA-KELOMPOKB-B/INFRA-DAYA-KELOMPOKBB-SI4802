<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-06 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Daftar Kosong.
 * Input: Daftar petugas dan keadaan kosong (fixture unik per TC).
 * Expected Output: Jika tidak ada petugas sistem memberi pesan khusus.
 */
class TC17_06_DaftarKosongTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_06_daftar_kosong(): void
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
            $this->hiddenRows(User::class, function () use ($url) {
                $this->get($url)->assertOk()->assertSee('Belum ada petugas lapangan');
            });
        };
    }
}

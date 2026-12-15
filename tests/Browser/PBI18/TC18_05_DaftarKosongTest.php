<?php

namespace Tests\Browser\PBI18;

use App\Models\DisposisiPenugasan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-05 [Normal]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Daftar Kosong.
 * Input: Daftar disposisi dan keadaan kosong (fixture unik per TC).
 * Expected Output: Daftar tanpa disposisi memberi informasi khusus.
 */
class TC18_05_DaftarKosongTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_05_daftar_kosong(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $b->visit($list)->assertSee($no);
            $this->hiddenRows(DisposisiPenugasan::class, function () use ($url) {
                $this->get($url)->assertOk()->assertSee('Belum ada disposisi yang dapat ditampilkan');
            });
        };
    }
}

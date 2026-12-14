<?php

namespace Tests\Browser\PBI16;

use App\Models\DisposisiPenugasan;
use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-05 [Normal]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Daftar Kosong.
 * Input: Daftar laporan siap disposisi (fixture unik per TC).
 * Expected Output: Tanpa laporan siap, daftar menampilkan informasi kosong.
 */
class TC16_05_DaftarKosongTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_05_daftar_kosong(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $this->hiddenRows(LaporanKerusakan::class, function () use ($url) {
                // Riwayat juga harus kosong agar tidak menunjuk ke laporan tersembunyi.
                $this->hiddenRows(DisposisiPenugasan::class, function () use ($url) {
                    $this->get($url)->assertOk()
                        ->assertViewHas('laporanSiapDisposisi', fn ($rows) => $rows->isEmpty())
                        ->assertSee('Belum ada laporan yang dapat didisposisikan');
                });
            });
        };
    }
}

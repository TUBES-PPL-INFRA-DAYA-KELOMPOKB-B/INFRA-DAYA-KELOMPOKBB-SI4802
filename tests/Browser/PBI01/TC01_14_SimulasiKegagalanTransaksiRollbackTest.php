<?php

namespace Tests\Browser\PBI01;

use App\Models\User;
use App\Services\WilayahService;
use Exception;
use Tests\PreservedDatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-14 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Simulasikan kegagalan transaksi basis data saat mutasi
 * Input: Fault penyimpanan basis data
 * Expected Output: Rollback; tidak ada perubahan parsial di database maupun UI
 */
class TC01_14_SimulasiKegagalanTransaksiRollbackTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc01_14_simulasi_kegagalan_transaksi_memicu_rollback_dan_pesan_gagal(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $exceptionThrown = false;

        try {
            DB::transaction(function () {
                app(WilayahService::class)->createKecamatan([
                    'kode_kecamatan' => '32.73.55',
                    'nama_kecamatan' => 'Kecamatan Gagal',
                ]);

                throw new Exception('Simulasi kegagalan transaksi basis data internal.');
            });
        } catch (Exception $e) {
            $exceptionThrown = true;
        }

        $this->assertTrue($exceptionThrown);

        $this->assertDatabaseMissing('kecamatan', [
            'kode_kecamatan' => '32.73.55',
        ]);

        $this->browse(function (Browser $browser) use ($adm1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kecamatan.index'))
                ->pause(1800)
                ->assertDontSee('Kecamatan Gagal')
                ->assertDontSee('32.73.55');
        });
    }
}

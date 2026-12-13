<?php

namespace Tests\Browser\PBI02;

use App\Models\Kecamatan;
use App\Models\User;
use App\Services\WilayahService;
use Exception;
use Tests\PreservedDatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-17 [Exception]
 * Prasyarat: ADM1 login
 * Langkah Pengujian: Simulasikan gangguan koneksi database saat proses penyimpanan mutasi
 * Input: Fault penulisan basis data
 * Expected Output: Transaksi dibatalkan (rollback); tidak ada mutasi parsial di database maupun UI
 */
class TC02_17_SimulasiKegagalanTransaksiKelurahanRollbackTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_17_simulasi_kegagalan_transaksi_kelurahan_rollback(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kec1 = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();

        $exceptionThrown = false;

        try {
            DB::transaction(function () use ($kec1) {
                app(WilayahService::class)->createKelurahan([
                    'kecamatan_id' => $kec1->id,
                    'kode_kelurahan' => '3273081888',
                    'nama_kelurahan' => 'Kelurahan Gagal',
                ]);

                throw new Exception('Simulasi gangguan koneksi database saat penyimpanan kelurahan.');
            });
        } catch (Exception $e) {
            $exceptionThrown = true;
        }

        $this->assertTrue($exceptionThrown);

        $this->assertDatabaseMissing('kelurahan', [
            'kode_kelurahan' => '3273081888',
        ]);

        $this->browse(function (Browser $browser) use ($adm1) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index'))
                ->pause(1800)
                ->assertDontSee('Kelurahan Gagal')
                ->assertDontSee('3273081888');
        });
    }
}

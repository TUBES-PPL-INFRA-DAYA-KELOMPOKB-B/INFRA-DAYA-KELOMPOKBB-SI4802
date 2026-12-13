<?php

namespace Tests\Browser\PBI03;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-04 [Normal]
 * Prasyarat: W1 mengisi form
 * Langkah Pengujian: Pilih KEC_COBLONG dan KEL_DAGO, lengkapi field lain, klik submit
 * Input: KEC_COBLONG; KEL_DAGO; field valid
 * Expected Output: Data tersimpan di laporan_kerusakan dengan kelurahan_id = KEL_DAGO; dialihkan dengan pesan sukses
 */
class TC03_04_SubmitLaporanDenganWilayahValidTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_04_submit_laporan_dengan_coblong_dago_tersimpan(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            [
                'tingkat_keparahan_default' => 'tinggi',
                'bobot_prioritas' => 3,
                'deskripsi' => 'Kerusakan jalan raya',
            ]
        );

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $dago = Kelurahan::where('kecamatan_id', $coblong->id)->where('nama_kelurahan', 'Dago')->firstOrFail();

        $this->browse(function (Browser $browser) use ($w1, $kategori, $coblong, $dago) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1000)
                ->typeSlowly('judul', 'Jalan Berlubang di Dago', 120)
                ->pause(400)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(400)
                ->attach('foto_bukti_sebelum', dirname(__DIR__).'/fixtures/sample_kerusakan.jpg')
                ->pause(400)
                ->typeSlowly('deskripsi_kondisi', 'Lubang jalan cukup dalam di kawasan Dago.', 100)
                ->pause(500)
                ->select('#kecamatan_select', (string) $coblong->id)
                ->waitFor("#kelurahan_id option[value='{$dago->id}']", 10)
                ->pause(600)
                ->select('#kelurahan_id', (string) $dago->id)
                ->pause(800)
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim')
                ->assertSee('berhasil dikirim')
                ->assertSee('INFRA-')
                ->pause(2000);
        });

        $this->assertDatabaseHas('laporan_kerusakan', [
            'warga_id' => $w1->id,
            'kelurahan_id' => $dago->id,
            'judul' => 'Jalan Berlubang di Dago',
        ]);
    }
}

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
 * TC03-05 [Exception]
 * Prasyarat: W1 mengisi form
 * Langkah Pengujian: Pilih KEC_COBLONG namun tidak memilih kelurahan, klik submit
 * Input: KEC_COBLONG; kelurahan_id = NULL
 * Expected Output: Validasi gagal; record tidak bertambah di database
 */
class TC03_05_SubmitTanpaMemilihKelurahanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_05_submit_tanpa_memilih_kelurahan_ditolak(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            [
                'tingkat_keparahan_default' => 'sedang',
                'bobot_prioritas' => 2,
                'deskripsi' => 'Kerusakan jalan raya',
            ]
        );

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $dago = Kelurahan::where('kecamatan_id', $coblong->id)->where('nama_kelurahan', 'Dago')->firstOrFail();

        $initialCount = \App\Models\LaporanKerusakan::count();

        $this->browse(function (Browser $browser) use ($w1, $kategori, $coblong, $dago) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1000)
                ->typeSlowly('judul', 'Laporan Tanpa Kelurahan', 120)
                ->pause(400)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(400)
                ->attach('foto_bukti_sebelum', dirname(__DIR__).'/fixtures/sample_kerusakan.jpg')
                ->pause(400)
                ->typeSlowly('deskripsi_kondisi', 'Mencoba submit tanpa memilih kelurahan.', 100)
                ->pause(500)
                ->select('#kecamatan_select', (string) $coblong->id)
                ->waitFor("#kelurahan_id option[value='{$dago->id}']", 10)
                ->pause(700)
                ->click('@submit-btn')
                ->pause(1500)
                ->assertPathIs('/warga/lapor');
        });

        $this->assertDatabaseCount('laporan_kerusakan', $initialCount);
        $this->assertDatabaseMissing('laporan_kerusakan', [
            'judul' => 'Laporan Tanpa Kelurahan',
        ]);
    }
}

<?php

namespace Tests\Browser\PBI03;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-06 [Exception]
 * Prasyarat: W1 mengisi form
 * Langkah Pengujian: Kosongkan dropdown kecamatan dan kelurahan, klik submit
 * Input: kecamatan_id = NULL; kelurahan_id = NULL
 * Expected Output: Validasi gagal; laporan tidak tersimpan
 */
class TC03_06_SubmitKecamatanDanKelurahanKosongTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_06_submit_kecamatan_dan_kelurahan_kosong_ditolak(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['tingkat_keparahan_default' => 'sedang', 'bobot_prioritas' => 2, 'deskripsi' => 'Deskripsi Jalan']
        );

        $initialCount = \App\Models\LaporanKerusakan::count();

        $this->browse(function (Browser $browser) use ($w1, $kategori) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1000)
                ->typeSlowly('judul', 'Laporan Wilayah Kosong', 120)
                ->pause(400)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(400)
                ->attach('foto_bukti_sebelum', dirname(__DIR__).'/fixtures/sample_kerusakan.jpg')
                ->pause(400)
                ->typeSlowly('deskripsi_kondisi', 'Mencoba submit tanpa memilih kecamatan dan kelurahan.', 100)
                ->pause(600)
                ->assertDisabled('#kelurahan_id')
                ->click('@submit-btn')
                ->pause(1500)
                ->assertPathIs('/warga/lapor');
        });

        $this->assertDatabaseCount('laporan_kerusakan', $initialCount);
        $this->assertDatabaseMissing('laporan_kerusakan', [
            'judul' => 'Laporan Wilayah Kosong',
        ]);
    }
}

<?php

namespace Tests\Browser\PBI03;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-09 [Normal]
 * Prasyarat: W1 membuka halaman edit laporan eksisting
 * Langkah Pengujian: Periksa nilai dropdown wilayah yang ditampilkan saat form edit dimuat
 * Input: Laporan dengan KEL_DAGO
 * Expected Output: Dropdown kecamatan terpilih "Coblong" dan dropdown kelurahan terpilih "Dago" otomatis
 */
class TC03_09_EditLaporanWilayahTerpilihOtomatisTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_09_edit_laporan_otomatis_memilih_coblong_dan_dago(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::factory()->create([
            'tingkat_keparahan_default' => 'sedang',
        ]);

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $dago = Kelurahan::where('kecamatan_id', $coblong->id)->where('nama_kelurahan', 'Dago')->firstOrFail();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-EDIT-'.uniqid(),
            'warga_id' => $w1->id,
            'kelurahan_id' => $dago->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Eksisting Dago',
            'deskripsi_kondisi' => 'Kondisi jalan rusak ringan.',
            'latitude' => -6.88500000,
            'longitude' => 107.61300000,
            'foto_bukti_sebelum' => 'laporan/sebelum/dummy.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($w1, $laporan, $coblong, $dago) {
                $browser->maximize()
                    ->visualLogin($w1)
                    ->visit(route('warga.laporan.edit', $laporan->id))
                    ->pause(1500)
                    ->assertSelected('#kecamatan_select', (string) $coblong->id)
                    ->assertSelected('#kelurahan_id', (string) $dago->id)
                    ->assertSeeIn('#kecamatan_select', 'Coblong')
                    ->assertSeeIn('#kelurahan_id', 'Dago')
                    ->pause(2000);
            });
        } finally {
            $laporan->delete();
        }
    }
}

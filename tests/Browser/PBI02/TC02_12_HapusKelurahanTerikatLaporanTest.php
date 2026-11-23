<?php

namespace Tests\Browser\PBI02;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC02-12 [Exception]
 * Prasyarat: ADM1 login; KEL_LAP terikat laporan
 * Langkah Pengujian: Pilih Hapus pada KEL_LAP -> konfirmasi hapus
 * Input: ID: KEL_LAP (memiliki laporan)
 * Expected Output: Ditolak; muncul pesan error integritas kelurahan tidak dapat dihapus
 */
class TC02_12_HapusKelurahanTerikatLaporanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_TC02_12_hapus_kelurahan_terikat_laporan_ditolak(): void
    {
        $adm1 = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kelLap = Kelurahan::has('laporan')->first();
        if (!$kelLap) {
            $kec1 = Kecamatan::firstOrCreate([
                'kode_kecamatan' => '32.73.08',
                'nama_kecamatan' => 'Coblong',
            ]);

            $kelLap = Kelurahan::firstOrCreate([
                'kecamatan_id' => $kec1->id,
                'kode_kelurahan' => '3273081001',
                'nama_kelurahan' => 'Dago',
            ]);

            $kategori = KategoriInfrastruktur::factory()->create([
                'tingkat_keparahan_default' => 'sedang',
            ]);

            LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-TEST-0001',
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelLap->id,
                'kategori_id' => $kategori->id,
                'judul' => 'Jalan Berlubang di Dago',
                'deskripsi_kondisi' => 'Lubang cukup dalam di bahu jalan.',
                'latitude' => -6.88500000,
                'longitude' => 107.61300000,
                'foto_bukti_sebelum' => 'laporan/sebelum/dummy.jpg',
                'status' => 'menunggu_verifikasi',
                'prioritas' => 'sedang',
            ]);
        }

        $this->browse(function (Browser $browser) use ($adm1, $kelLap) {
            $browser->maximize()
                ->visualLogin($adm1)
                ->visit(route('admin.kelurahan.index', ['edit_id' => $kelLap->id]))
                ->pause(1200)
                ->press('Hapus kelurahan')
                ->waitForText('Kelurahan tidak dapat dihapus karena masih digunakan dalam laporan kerusakan.')
                ->assertSee('Kelurahan tidak dapat dihapus karena masih digunakan dalam laporan kerusakan.')
                ->pause(1800);
        });

        $this->assertDatabaseHas('kelurahan', [
            'id' => $kelLap->id,
            'nama_kelurahan' => $kelLap->nama_kelurahan,
        ]);
    }
}

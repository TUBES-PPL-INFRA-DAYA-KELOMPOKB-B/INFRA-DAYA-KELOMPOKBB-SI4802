<?php

namespace Tests\Browser\PBI24;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class AC24_02_WargaLainTidakDapatMengirimPenilaianTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // AC24-02: Warga lain (bukan pelapor) tidak dapat mengakses atau mengirim penilaian laporan
    public function test_ac24_02_warga_lain_tidak_dapat_mengirim_penilaian(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $pemilik = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $wargaLain = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $lapDone = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $pemilik->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji AC24-02 '.uniqid(),
            'deskripsi_kondisi' => 'Perbaikan jalan telah selesai.',
            'latitude' => -6.89200000,
            'longitude' => 107.61800000,
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/after.jpg',
            'selesai_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($wargaLain, $lapDone) {
            $browser->visualLogin($wargaLain)
                ->step('AC24-02: Warga lain mencoba membuka laporan milik pelapor lain')
                ->visit(route('warga.laporan.show', $lapDone->id))
                ->waitForText('403', 5)
                ->assertSee('403')
                ->success('AC24-02 SELESAI: Akses warga lain ditolak dengan 403 Forbidden.');
        });

        $this->assertDatabaseMissing('umpan_balik', [
            'laporan_id' => $lapDone->id,
            'warga_id' => $wargaLain->id,
        ]);
    }
}

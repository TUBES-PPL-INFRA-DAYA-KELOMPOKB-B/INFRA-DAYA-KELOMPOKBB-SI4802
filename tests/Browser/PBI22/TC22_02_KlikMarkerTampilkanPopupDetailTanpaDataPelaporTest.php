<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_02_KlikMarkerTampilkanPopupDetailTanpaDataPelaporTest extends DuskTestCase
{
    // TC22-02 / AC22-05, AC22-11: Klik marker menampilkan popup detail laporan tanpa mengekspos data pribadi pelapor
    public function test_tc22_02_klik_marker_tampilkan_popup_detail_tanpa_data_pelapor(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create([
            'name' => 'Pelapor Rahasia TC2202',
            'email' => 'rahasia.tc2202.'.uniqid().'@example.test',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $tiket = 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Perbaikan Lampu Jalan Dago '.uniqid(),
            'deskripsi_kondisi' => 'Lampu jalan mati sudah diperbaiki.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
        ]);

        $this->browse(function (Browser $browser) use ($laporan, $kategori, $kelurahan, $kecamatan, $warga) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 2: Menyaring marker berdasarkan nomor tiket agar fokus ke marker target');
            $browser->typeSlowly('@filter-search', $laporan->nomor_tiket, 40)
                ->waitForTextIn('@marker-count', 'Menampilkan 1 titik infrastruktur', 10)
                ->waitFor('#leafletPublicMap .marker-status-selesai', 5);

            $browser->showHud('Step 3: Mengklik marker laporan berstatus Selesai');
            $browser->click('#leafletPublicMap .marker-status-selesai')
                ->waitFor('.leaflet-popup-content', 5)
                ->waitForTextIn('.leaflet-popup-content', $laporan->nomor_tiket, 5);

            $browser->showHud('Step 4: Memverifikasi isi popup (tiket, judul, kategori, status, wilayah, tautan) tanpa data pelapor');
            $browser->assertSeeIn('.leaflet-popup-content', $laporan->nomor_tiket)
                ->assertSeeIn('.leaflet-popup-content', $laporan->judul)
                ->assertSeeIn('.leaflet-popup-content', $kategori->nama_kategori)
                ->assertSeeIn('.leaflet-popup-content', 'Selesai')
                ->assertSeeIn('.leaflet-popup-content', $kelurahan->nama_kelurahan)
                ->assertSeeIn('.leaflet-popup-content', $kecamatan->nama_kecamatan)
                ->assertSeeIn('.leaflet-popup-content', 'Lacak Tiket')
                ->assertDontSeeIn('.leaflet-popup-content', $warga->name)
                ->assertDontSeeIn('.leaflet-popup-content', $warga->email);
        });
    }
}

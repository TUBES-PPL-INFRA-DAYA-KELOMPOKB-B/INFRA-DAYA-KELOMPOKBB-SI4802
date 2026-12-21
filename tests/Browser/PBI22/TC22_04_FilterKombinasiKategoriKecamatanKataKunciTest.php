<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_04_FilterKombinasiKategoriKecamatanKataKunciTest extends DuskTestCase
{
    // TC22-04 / AC22-06, AC22-07: Filter kombinasi Kategori + Kecamatan + Kata Kunci (AND) menampilkan hanya marker yang cocok
    public function test_tc22_04_filter_kombinasi_kategori_kecamatan_dan_kata_kunci(): void
    {
        $kecCoblong = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelDago = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecCoblong->id], ['kode_kelurahan' => '32.73.06.1001']);

        $kecCicendo = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Cicendo'], ['kode_kecamatan' => '32.73.05']);
        $kelPasirkaliki = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Pasirkaliki', 'kecamatan_id' => $kecCicendo->id], ['kode_kelurahan' => '32.73.05.1001']);

        $katJalan = KategoriInfrastruktur::firstOrCreate(['nama_kategori' => 'Jalan Raya'], ['deskripsi' => 'Jalan raya kota', 'bobot_prioritas' => 3]);
        $katDrainase = KategoriInfrastruktur::firstOrCreate(['nama_kategori' => 'Drainase'], ['deskripsi' => 'Saluran air', 'bobot_prioritas' => 2]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $keyword = 'berlubang'.uniqid();

        $laporanTarget = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelDago->id,
            'kategori_id' => $katJalan->id,
            'judul' => "Aspal {$keyword} Simpang Dago",
            'deskripsi_kondisi' => 'Target kombinasi filter.',
            'latitude' => -6.88500000,
            'longitude' => 107.61300000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        // Laporan pembanding (kecamatan berbeda tapi kata kunci & kategori sama)
        LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelPasirkaliki->id,
            'kategori_id' => $katJalan->id,
            'judul' => "Aspal {$keyword} Cicendo",
            'deskripsi_kondisi' => 'Pembanding beda kecamatan.',
            'latitude' => -6.90500000,
            'longitude' => 107.60100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
        ]);

        // Laporan pembanding (kategori berbeda di Coblong)
        LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelDago->id,
            'kategori_id' => $katDrainase->id,
            'judul' => "Drainase {$keyword} Dago",
            'deskripsi_kondisi' => 'Pembanding beda kategori.',
            'latitude' => -6.88600000,
            'longitude' => 107.61400000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
        ]);

        $this->browse(function (Browser $browser) use ($katJalan, $kecCoblong, $keyword, $laporanTarget) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 2: Memilih Kategori, Kecamatan Coblong, dan mengisi Kata Kunci');
            $browser->select('@filter-kategori', (string) $katJalan->id)
                ->select('@filter-kecamatan', (string) $kecCoblong->id)
                ->typeSlowly('@filter-search', $keyword, 40)
                ->pause(600)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 3: Memverifikasi hanya 1 marker yang memenuhi seluruh kondisi filter (AND)');
            $browser->waitForTextIn('@marker-count', 'Menampilkan 1 titik infrastruktur', 10)
                ->waitFor('#leafletPublicMap .custom-leaflet-marker', 5)
                ->click('#leafletPublicMap .custom-leaflet-marker')
                ->waitFor('.leaflet-popup-content', 5)
                ->assertSeeIn('.leaflet-popup-content', $laporanTarget->nomor_tiket)
                ->assertSeeIn('.leaflet-popup-content', $laporanTarget->judul);
        });
    }
}

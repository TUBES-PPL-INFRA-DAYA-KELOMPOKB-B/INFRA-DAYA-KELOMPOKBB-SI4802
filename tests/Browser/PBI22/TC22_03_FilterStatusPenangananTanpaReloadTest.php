<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_03_FilterStatusPenangananTanpaReloadTest extends DuskTestCase
{
    // TC22-03 / AC22-06, AC22-07: Filter Status Penanganan = "Selesai" memperbarui marker dan jumlah titik tanpa reload halaman
    public function test_tc22_03_filter_status_selesai_perbarui_marker_tanpa_reload(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        foreach (['menunggu_verifikasi', 'diproses', 'selesai'] as $idx => $status) {
            LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999).$idx,
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => "Uji TC22-03 {$status} ".uniqid(),
                'deskripsi_kondisi' => 'Kondisi kerusakan untuk uji filter status.',
                'latitude' => -6.89000000 + ($idx * 0.002),
                'longitude' => 107.61000000 + ($idx * 0.002),
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $status,
                'prioritas' => 'sedang',
            ]);
        }

        $expectedSelesaiCount = min(LaporanKerusakan::where('status', 'selesai')->count(), 500);

        $this->browse(function (Browser $browser) use ($expectedSelesaiCount) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            // Tandai halaman saat ini untuk memastikan tidak terjadi full page reload saat filter dipilih
            $browser->script('window.__petaNoReloadMarker = true;');

            $browser->showHud('Step 2: Memilih filter Status Penanganan = "Tuntas Diperbaiki" (selesai)');
            $browser->select('@filter-status', 'selesai')
                ->pause(300)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 3: Memverifikasi hanya marker hijau (selesai) yang tampil dan halaman tidak reload');
            $browser->assertSeeIn('@marker-count', "Menampilkan {$expectedSelesaiCount} titik infrastruktur")
                ->waitFor('#leafletPublicMap .marker-status-selesai', 5)
                ->assertMissing('#leafletPublicMap .marker-status-menunggu_verifikasi')
                ->assertMissing('#leafletPublicMap .marker-status-diproses');

            $noReload = $browser->script('return window.__petaNoReloadMarker === true;');
            $this->assertTrue($noReload[0] ?? false, 'Halaman tidak boleh melakukan full reload saat filter diterapkan.');
        });
    }
}

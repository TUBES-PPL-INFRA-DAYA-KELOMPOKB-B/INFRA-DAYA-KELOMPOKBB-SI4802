<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_01_BukaPetaPublikTampilkanMarkerDanStatistikTest extends DuskTestCase
{
    // TC22-01 / AC22-01, AC22-02, AC22-03, AC22-04: Pengunjung membuka /peta-publik dan melihat marker berwarna sesuai status serta kartu ringkasan
    public function test_tc22_01_buka_peta_publik_tampilkan_marker_berwarna_dan_statistik(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $tag = uniqid();
        $statuses = [
            ['status' => 'menunggu_verifikasi', 'lat' => -6.89148000, 'lng' => 107.61065900],
            ['status' => 'diproses', 'lat' => -6.89348000, 'lng' => 107.61265900],
            ['status' => 'selesai', 'lat' => -6.89548000, 'lng' => 107.61465900],
        ];

        foreach ($statuses as $idx => $item) {
            LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999).$idx,
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => "Uji TC22-01 {$item['status']} {$tag}",
                'deskripsi_kondisi' => 'Kondisi kerusakan untuk uji tampilan marker peta publik.',
                'latitude' => $item['lat'],
                'longitude' => $item['lng'],
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $item['status'],
                'prioritas' => 'sedang',
            ]);
        }

        $expectedTotal = LaporanKerusakan::count();
        $expectedMenunggu = LaporanKerusakan::where('status', 'menunggu_verifikasi')->count();
        $expectedDiproses = LaporanKerusakan::where('status', 'diproses')->count();
        $expectedSelesai = LaporanKerusakan::where('status', 'selesai')->count();
        $expectedMapCount = min($expectedTotal, 500);

        $this->browse(function (Browser $browser) use ($expectedTotal, $expectedMenunggu, $expectedDiproses, $expectedSelesai, $expectedMapCount) {
            $browser->showHud('Step 1: Membuka halaman Peta Sebaran Kerusakan Infrastruktur (/peta-publik) tanpa login');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 2: Memverifikasi kartu ringkasan statistik sesuai data laporan');
            $browser->assertSeeIn('@stat-total', (string) $expectedTotal)
                ->assertSeeIn('@stat-menunggu', (string) $expectedMenunggu)
                ->assertSeeIn('@stat-diproses', (string) $expectedDiproses)
                ->assertSeeIn('@stat-selesai', (string) $expectedSelesai);

            $browser->showHud('Step 3: Memverifikasi teks jumlah titik dan marker berwarna untuk ketiga status');
            $browser->assertSeeIn('@marker-count', "Menampilkan {$expectedMapCount} titik infrastruktur")
                ->waitFor('#leafletPublicMap .marker-status-menunggu_verifikasi', 5)
                ->waitFor('#leafletPublicMap .marker-status-diproses', 5)
                ->waitFor('#leafletPublicMap .marker-status-selesai', 5)
                ->assertPresent('#leafletPublicMap [data-status="menunggu_verifikasi"]')
                ->assertPresent('#leafletPublicMap [data-status="diproses"]')
                ->assertPresent('#leafletPublicMap [data-status="selesai"]');
        });
    }
}

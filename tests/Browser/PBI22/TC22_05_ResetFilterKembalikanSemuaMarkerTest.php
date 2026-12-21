<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_05_ResetFilterKembalikanSemuaMarkerTest extends DuskTestCase
{
    // TC22-05 / AC22-08: Klik tombol Reset Filter mengembalikan seluruh filter ke nilai awal dan menampilkan kembali semua marker
    public function test_tc22_05_reset_filter_kembalikan_semua_filter_dan_marker(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $tiket = 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji TC22-05 Reset Filter '.uniqid(),
            'deskripsi_kondisi' => 'Data untuk uji reset filter.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
        ]);

        // Pastikan minimal ada 2 laporan berbeda status agar hasil filter berbeda dengan total awal
        LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji TC22-05 Pembanding '.uniqid(),
            'deskripsi_kondisi' => 'Data pembanding uji reset filter.',
            'latitude' => -6.89348000,
            'longitude' => 107.61265900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'rendah',
        ]);

        $expectedTotalCount = min(LaporanKerusakan::count(), 500);

        $this->browse(function (Browser $browser) use ($kategori, $kecamatan, $tiket, $expectedTotalCount) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10)
                ->assertSeeIn('@marker-count', "Menampilkan {$expectedTotalCount} titik infrastruktur");

            $browser->showHud('Step 2: Menerapkan beberapa filter (Kategori, Status, Kecamatan, Kata Kunci)');
            $browser->select('@filter-kategori', (string) $kategori->id)
                ->select('@filter-status', 'selesai')
                ->select('@filter-kecamatan', (string) $kecamatan->id)
                ->typeSlowly('@filter-search', $tiket, 40)
                ->waitForTextIn('@marker-count', 'Menampilkan 1 titik infrastruktur', 10);

            $browser->showHud('Step 3: Mengklik tombol Reset Filter');
            $browser->click('@btn-reset-filter')
                ->pause(300)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 4: Memverifikasi seluruh filter kembali ke nilai awal dan semua marker tampil kembali');
            $browser->assertSelected('@filter-kategori', '')
                ->assertSelected('@filter-status', '')
                ->assertSelected('@filter-kecamatan', '')
                ->assertInputValue('@filter-search', '')
                ->assertSeeIn('@marker-count', "Menampilkan {$expectedTotalCount} titik infrastruktur");
        });
    }
}

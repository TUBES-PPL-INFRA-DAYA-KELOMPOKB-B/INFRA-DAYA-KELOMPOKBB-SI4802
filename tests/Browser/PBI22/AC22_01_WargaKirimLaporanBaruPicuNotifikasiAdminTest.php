<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class AC22_01_WargaKirimLaporanBaruPicuNotifikasiAdminTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // AC22-01: Warga kirim laporan baru memicu notifikasi untuk Admin
    public function test_ac22_01_warga_kirim_laporan_baru_memicu_notifikasi_admin(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $fixtureFoto = dirname(__DIR__).'/fixtures/sample_kerusakan.jpg';
        $judul = 'Aduan Baru Notif Admin '.uniqid();

        $this->browse(function (Browser $wargaBrowser, Browser $adminBrowser) use ($warga, $admin, $kecamatan, $kelurahan, $kategori, $fixtureFoto, $judul) {
            $wargaBrowser->visualLogin($warga)
                ->step('AC22-01: Warga mengisi form laporan baru di browser')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->typeSlowly('judul', $judul, 80)
                ->select('kategori_id', (string) $kategori->id)
                ->typeSlowly('deskripsi_kondisi', 'Kondisi jalan rusak parah memicu notifikasi admin.', 60)
                ->select('#kecamatan_select', (string) $kecamatan->id)
                ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                ->select('#kelurahan_id', (string) $kelurahan->id)
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->step('Warga mengirim laporan baru')
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10);

            $laporan = LaporanKerusakan::where('judul', $judul)->latest('id')->firstOrFail();

            $this->assertDatabaseHas('notifikasi', [
                'user_id' => $admin->id,
                'laporan_id' => $laporan->id,
                'status' => Notifikasi::STATUS_BELUM_DIBACA,
            ]);

            $adminBrowser->visualLogin($admin)
                ->step('Admin memeriksa badge dan panel notifikasi laporan baru')
                ->visit(route('dashboard'))
                ->waitFor('@notifikasi-badge', 5)
                ->click('@notifikasi-bell-btn')
                ->waitFor('@notifikasi-panel', 5)
                ->assertSee($laporan->nomor_tiket)
                ->success('AC22-01 SELESAI: Admin menerima notifikasi aduan baru.');
        });
    }
}

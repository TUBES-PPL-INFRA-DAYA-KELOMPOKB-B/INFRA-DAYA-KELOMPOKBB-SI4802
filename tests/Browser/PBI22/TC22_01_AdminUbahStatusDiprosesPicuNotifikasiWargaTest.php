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

class TC22_01_AdminUbahStatusDiprosesPicuNotifikasiWargaTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC22-01 / AC22-02: Admin ubah status laporan ke "Diproses" memicu notifikasi untuk Warga pelapor
    public function test_tc22_01_admin_ubah_status_laporan_ke_diproses_memicu_notifikasi_warga(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji TC22-01 '.uniqid(),
            'deskripsi_kondisi' => 'Kondisi kerusakan untuk uji notifikasi perubahan status.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        $this->browse(function (Browser $adminBrowser, Browser $wargaBrowser) use ($admin, $warga, $laporan) {
            $adminBrowser->visualLogin($admin)
                ->step('TC22-01: Admin membuka detail laporan untuk verifikasi')
                ->visit(route('admin.verifikasi.show', $laporan->id))
                ->waitFor('@select-prioritas', 5)
                ->step('Admin memilih prioritas tinggi dan menyetujui laporan ke status Diproses')
                ->select('@select-prioritas', 'tinggi')
                ->click('@btn-setujui')
                ->waitForDialog(5)
                ->acceptDialog()
                ->waitForText('Diproses', 10);

            $this->assertDatabaseHas('laporan_kerusakan', [
                'id' => $laporan->id,
                'status' => 'diproses',
            ]);

            $this->assertDatabaseHas('notifikasi', [
                'user_id' => $warga->id,
                'laporan_id' => $laporan->id,
                'status' => Notifikasi::STATUS_BELUM_DIBACA,
            ]);

            $wargaBrowser->visualLogin($warga)
                ->step('Warga memeriksa lonceng notifikasi setelah status diperbarui Admin')
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@notifikasi-badge', 5)
                ->assertSeeIn('@notifikasi-badge', '1')
                ->success('TC22-01 SELESAI: Notifikasi status Diproses tampil pada lonceng Warga.');
        });
    }
}

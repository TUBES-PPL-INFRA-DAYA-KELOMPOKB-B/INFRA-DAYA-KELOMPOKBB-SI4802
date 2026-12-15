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

class AC22_03_AdminBuatDisposisiPicuNotifikasiPetugasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // AC22-03: Admin menerbitkan disposisi memicu notifikasi untuk Petugas
    public function test_ac22_03_admin_buat_disposisi_memicu_notifikasi_petugas(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji Disposisi Notif '.uniqid(),
            'deskripsi_kondisi' => 'Kondisi kerusakan siap didisposisikan ke petugas.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        $this->browse(function (Browser $adminBrowser, Browser $petugasBrowser) use ($admin, $petugas, $laporan) {
            $adminBrowser->visualLogin($admin)
                ->step('AC22-03: Admin membuka form buat disposisi')
                ->visit(route('admin.disposisi.create'))
                ->waitFor('@select-laporan-id', 5)
                ->select('@select-laporan-id', (string) $laporan->id)
                ->select('@select-petugas-id', (string) $petugas->id)
                ->typeSlowly('@input-catatan-instruksi', 'Segera lakukan perbaikan di titik lokasi.', 60)
                ->step('Admin menerbitkan Surat Tugas (SPT)')
                ->click('@btn-submit-disposisi')
                ->waitForText($laporan->nomor_tiket, 10);

            $this->assertDatabaseHas('notifikasi', [
                'user_id' => $petugas->id,
                'laporan_id' => $laporan->id,
                'status' => Notifikasi::STATUS_BELUM_DIBACA,
            ]);

            $petugasBrowser->visualLogin($petugas)
                ->step('Petugas memeriksa badge dan dropdown notifikasi penugasan baru')
                ->visit(route('dashboard'))
                ->waitFor('@notifikasi-badge', 5)
                ->click('@notifikasi-bell-btn')
                ->waitFor('@notifikasi-panel', 5)
                ->assertSee($laporan->nomor_tiket)
                ->success('AC22-03 SELESAI: Petugas menerima notifikasi disposisi baru.');
        });
    }
}

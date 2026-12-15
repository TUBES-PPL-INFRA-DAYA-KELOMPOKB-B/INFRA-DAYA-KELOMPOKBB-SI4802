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

class TC22_03_KlikNotifikasiRedirectKeDetailDanStatusSudahDibacaTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC22-03 / AC22-05, AC22-06: Buka dropdown, klik notifikasi -> redirect ke detail laporan, status jadi Sudah Dibaca, badge berkurang
    public function test_tc22_03_klik_notifikasi_redirect_ke_detail_laporan_dan_status_jadi_sudah_dibaca(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji TC22-03 '.uniqid(),
            'deskripsi_kondisi' => 'Kondisi kerusakan untuk uji klik notifikasi.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        $laporan->update(['status' => 'diproses']);

        $notif = Notifikasi::where('user_id', $warga->id)
            ->where('laporan_id', $laporan->id)
            ->latest('id')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($warga, $laporan, $notif) {
            $browser->visualLogin($warga)
                ->step('TC22-03: Membuka dropdown lonceng notifikasi')
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@notifikasi-bell-btn', 5)
                ->click('@notifikasi-bell-btn')
                ->waitFor("@notifikasi-item-{$notif->id}", 5)
                ->step('Mengklik item notifikasi untuk membuka detail laporan')
                ->click("@notifikasi-item-{$notif->id}")
                ->waitForText($laporan->nomor_tiket, 10)
                ->assertPathIs("/warga/laporan/{$laporan->id}")
                ->assertMissing('@notifikasi-badge')
                ->success('TC22-03 SELESAI: Redirect ke detail laporan dan badge berkurang.');
        });

        $this->assertDatabaseHas('notifikasi', [
            'id' => $notif->id,
            'status' => Notifikasi::STATUS_SUDAH_DIBACA,
        ]);
    }
}

<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class TC22_02_WargaCekLoncengMenampilkanBadgeUnreadTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC22-02 / AC22-04: Warga cek lonceng di dashboard menampilkan badge merah +1 unread
    public function test_tc22_02_warga_cek_lonceng_menampilkan_badge_unread(): void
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
            'judul' => 'Uji TC22-02 '.uniqid(),
            'deskripsi_kondisi' => 'Kondisi kerusakan untuk uji badge notifikasi.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        $laporan->update(['status' => 'diproses']);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->visualLogin($warga)
                ->step('TC22-02: Membuka halaman laporan warga untuk memeriksa badge merah pada lonceng')
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@notifikasi-badge', 5)
                ->assertSeeIn('@notifikasi-badge', '1')
                ->success('TC22-02 SELESAI: Badge merah +1 unread tampil pada ikon lonceng.');
        });
    }
}

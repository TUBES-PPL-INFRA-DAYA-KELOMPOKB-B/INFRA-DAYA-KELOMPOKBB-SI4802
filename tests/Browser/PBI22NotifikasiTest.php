<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class PBI22NotifikasiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc22_02_03_dan_tandai_semua_dibaca_di_browser(): void
    {
        $warga = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => '32.73.98',
            'nama_kecamatan' => 'Kecamatan Uji Notif',
        ]);
        $kelurahan = Kelurahan::first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273981001',
            'nama_kelurahan' => 'Kelurahan Uji Notif',
        ]);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'deskripsi' => 'Kategori uji',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261201-9901',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji Notifikasi Browser',
            'deskripsi_kondisi' => 'Kondisi uji notifikasi.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        // Memicu notifikasi perubahan status untuk warga
        $laporan->update(['status' => 'diproses']);

        // Tambah 1 notifikasi lagi agar total belum dibaca = 2
        $notifKedua = Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Notifikasi Kedua',
            'pesan' => 'Notifikasi tambahan untuk uji tandai semua.',
            'tautan' => route('warga.laporan.show', $laporan->id, false),
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $notifPertama = Notifikasi::where('user_id', $warga->id)
            ->where('id', '!=', $notifKedua->id)
            ->latest('id')
            ->firstOrFail();

        try {
            $this->browse(function (Browser $browser) use ($warga, $laporan, $notifPertama) {
                $browser->maximize()
                    ->visualLogin($warga)
                    ->visit(route('warga.laporan.saya'))
                    ->waitFor('@notifikasi-badge')
                    ->assertSeeIn('@notifikasi-badge', '2')
                    ->click('@notifikasi-bell-btn')
                    ->waitFor('@notifikasi-panel')
                    ->assertSee('Status Laporan Berubah')
                    ->click("@notifikasi-item-{$notifPertama->id}")
                    ->waitForLocation("/warga/laporan/{$laporan->id}")
                    ->assertPathIs("/warga/laporan/{$laporan->id}")
                    ->waitFor('@notifikasi-badge')
                    ->assertSeeIn('@notifikasi-badge', '1')
                    ->click('@notifikasi-bell-btn')
                    ->waitFor('@notifikasi-tandai-semua-btn')
                    ->click('@notifikasi-tandai-semua-btn')
                    ->pause(800)
                    ->assertMissing('@notifikasi-badge');
            });

            $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->belumDibaca()->count());
        } finally {
            $laporan->delete();
        }
    }
}

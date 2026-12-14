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

class PBI28_NotifikasiStatusLaporanDuskTest extends DuskTestCase
{
    protected function getSetupData(): array
    {
        $kecamatan = Kecamatan::firstOrCreate(
            ['nama_kecamatan' => 'Coblong'],
            ['kode_kecamatan' => '32.73.06']
        );

        $kelurahan = Kelurahan::firstOrCreate(
            ['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id],
            ['kode_kelurahan' => '32.73.06.1001']
        );

        $kategori = KategoriInfrastruktur::first()
            ?? KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Raya / Trotoar', 'bobot_prioritas' => 3]);

        $warga = User::where('email', 'warga@bandung.go.id')->first()
            ?? User::factory()->create(['name' => 'Warga Pelapor', 'email' => 'warga@bandung.go.id', 'role' => 'warga']);

        return compact('kecamatan', 'kelurahan', 'kategori', 'warga');
    }

    /**
     * TC28-02, TC28-03, TC28-04:
     * W1 melihat badge lonceng "1", klik lonceng membuka dropdown notifikasi,
     * klik item NOTIF_UNREAD -> read_at terisi, badge hilang, dan redirect ke detail LAP1.
     */
    public function test_tc28_02_03_04_badge_lonceng_dropdown_dan_klik_notifikasi_ke_detail(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];

        Notifikasi::where('user_id', $warga->id)->delete();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji Notifikasi Navbar & Dropdown TC28',
            'deskripsi_kondisi' => 'Jalan berlubang perlu perbaikan segera.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'tinggi',
        ]);

        $laporan->update(['status' => 'diproses']);
        $notif = Notifikasi::where('user_id', $warga->id)->latest('id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($warga, $laporan, $notif) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@notif-bell', 5)
                ->assertSeeIn('@notif-badge', '1')
                ->click('@notif-bell')
                ->waitFor('@notif-dropdown', 5)
                ->assertSee('Laporan diverifikasi')
                ->assertSee($laporan->nomor_tiket)
                ->click("@dropdown-notif-{$notif->id}")
                ->waitForLocation("/warga/laporan/{$laporan->id}", 10)
                ->assertSee($laporan->nomor_tiket)
                ->assertMissing('@notif-badge');
        });

        $this->assertNotNull($notif->fresh()->read_at);
    }

    /**
     * TC28-05: W1 memiliki 3 NOTIF_UNREAD -> klik "Tandai Semua Dibaca" -> badge counter menjadi 0.
     * TC28-06: W1 tanpa notifikasi -> klik ikon lonceng -> tampil "Belum ada pemberitahuan".
     */
    public function test_tc28_05_dan_tc28_06_tandai_semua_dibaca_dan_empty_state_dropdown(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];

        Notifikasi::where('user_id', $warga->id)->delete();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji 3 Notifikasi Unread TC28-05',
            'deskripsi_kondisi' => 'Lampu PJU padam di jalan utama.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            Notifikasi::create([
                'user_id' => $warga->id,
                'laporan_id' => $laporan->id,
                'nomor_tiket' => $laporan->nomor_tiket,
                'judul' => "Notifikasi #{$i}",
                'pesan' => "Pembaruan progres #{$i} untuk {$laporan->nomor_tiket}",
                'status_laporan' => 'diproses',
                'read_at' => null,
            ]);
        }

        $this->browse(function (Browser $browser) use ($warga) {
            // TC28-05: 3 unread -> klik Tandai Semua Dibaca -> counter 0
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@notif-bell', 5)
                ->assertSeeIn('@notif-badge', '3')
                ->click('@notif-bell')
                ->waitFor('@dropdown-mark-all-read', 5)
                ->click('@dropdown-mark-all-read')
                ->waitForText('Semua notifikasi telah ditandai sebagai dibaca', 10)
                ->assertSeeIn('@unread-count', '0')
                ->assertMissing('@notif-badge');

            // TC28-06: Klik ikon lonceng saat tidak ada notifikasi unread -> "Belum ada pemberitahuan"
            $browser->click('@notif-bell')
                ->waitFor('@dropdown-empty', 5)
                ->assertSeeIn('@dropdown-empty', 'Belum ada pemberitahuan');
        });
    }
}

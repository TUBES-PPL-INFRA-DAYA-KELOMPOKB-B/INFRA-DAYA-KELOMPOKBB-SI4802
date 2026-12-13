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

    public function test_pbi28_01_halaman_notifikasi_tampil_dengan_indikator_belum_dibaca_dan_klik_menuju_detail(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];

        Notifikasi::where('user_id', $warga->id)->delete();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji Notifikasi Dusk PBI-28',
            'deskripsi_kondisi' => 'Jalan berlubang perlu perbaikan segera.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'tinggi',
        ]);

        // Memicu notifikasi otomatis melalui observer
        $laporan->update(['status' => 'diproses']);
        $notif = Notifikasi::where('user_id', $warga->id)->latest('id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($warga, $laporan, $notif) {
            $browser->loginAs($warga)
                ->step('PBI28-01: Membuka halaman Notifikasi status laporan Portal Warga')
                ->visit(route('warga.notifikasi.index'))
                ->waitFor('@kotak-notifikasi', 5)
                ->assertSee('Notifikasi status laporan')
                ->assertSee('Kotak notifikasi')
                ->assertSee('Pengaturan')
                ->assertSeeIn('@unread-count', '1')
                ->assertSee('Belum dibaca')
                ->assertSee('Laporan diverifikasi')
                ->assertSee($laporan->nomor_tiket)
                ->step('Mengklik item notifikasi untuk menandai dibaca & membuka detail tiket')
                ->click("@notif-item-{$notif->id}")
                ->waitForLocation("/warga/laporan/{$laporan->id}", 10)
                ->assertSee($laporan->nomor_tiket)
                ->success('PBI28-01 SELESAI: Notifikasi ditandai dibaca & diarahkan ke detail laporan!');
        });

        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_pbi28_02_tombol_tandai_semua_dibaca_dan_empty_state(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];

        Notifikasi::where('user_id', $warga->id)->delete();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji Tandai Semua Dibaca PBI-28',
            'deskripsi_kondisi' => 'Lampu PJU padam di jalan utama.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        $laporan->update(['status' => 'diproses']);
        $laporan->update(['status' => 'selesai', 'selesai_at' => now()]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->step('PBI28-02: Membuka halaman Notifikasi dengan 2 item belum dibaca')
                ->visit(route('warga.notifikasi.index'))
                ->waitFor('@btn-mark-all-read', 5)
                ->assertSeeIn('@unread-count', '2')
                ->step('Menekan tombol "Tandai semua dibaca" pada panel Pengaturan')
                ->click('@btn-mark-all-read')
                ->waitForText('Semua notifikasi telah ditandai sebagai dibaca', 10)
                ->assertSeeIn('@unread-count', '0')
                ->assertSee('Sudah dibaca')
                ->success('PBI28-02 SELESAI: Seluruh notifikasi berhasil ditandai dibaca (0 belum dibaca)!');
        });

        // Verifikasi empty state pada akun warga baru tanpa notifikasi
        $wargaBaru = User::factory()->create(['role' => 'warga']);
        $this->browse(function (Browser $browser) use ($wargaBaru) {
            $browser->loginAs($wargaBaru)
                ->step('PBI28-03: Verifikasi tampilan empty state untuk warga tanpa notifikasi')
                ->visit(route('warga.notifikasi.index'))
                ->waitFor('@empty-notifikasi', 5)
                ->assertSee('Belum ada notifikasi')
                ->success('PBI28-03 SELESAI: Tampilan empty state tampil jelas dan informatif!');
        });
    }
}


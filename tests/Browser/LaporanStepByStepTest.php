<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Interaktif Step-by-Step untuk Alur Laporan Warga per Kasus Uji (TC).
 * 
 * CATATAN PENTING:
 * File ini TIDAK menggunakan DatabaseMigrations agar data yang dibuat, diubah,
 * atau dibatalkan tetap TERSIMPAN secara permanen di database lokal (infradaya_dev)
 * sehingga pengguna DAPAT MELIHAT PERUBAHAN LANGSUNG di browser localhost (http://127.0.0.1:8000).
 */
class LaporanStepByStepTest extends DuskTestCase
{
    /**
     * Dapatkan akun Warga Pelapor aktif.
     */
    protected function getWarga(): User
    {
        $warga = User::where('email', 'warga@bandung.go.id')->first()
            ?? User::where('role', 'warga')->first();

        if (! $warga) {
            $warga = User::factory()->create([
                'name' => 'Warga Pelapor',
                'email' => 'warga@bandung.go.id',
                'role' => 'warga',
                'is_active' => true,
            ]);
        }

        return $warga;
    }

    /**
     * Dapatkan ID Kategori, Kecamatan, dan Kelurahan yang valid.
     */
    protected function getWilayahData(): array
    {
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'bobot_prioritas' => 3,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::factory()->create([
            'nama_kecamatan' => 'Coblong',
            'kode_kecamatan' => '32.73.06',
        ]);

        $kelurahan = Kelurahan::where('kecamatan_id', $kecamatan->id)->first() ?? Kelurahan::factory()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_kelurahan' => 'Dago',
            'kode_kelurahan' => 'KEL-DAGO-01',
        ]);

        return compact('kategori', 'kecamatan', 'kelurahan');
    }

    /**
     * TC07-01 / STEP 1: Buat laporan baru oleh Warga Pelapor.
     * Perintah: php artisan dusk --browse --filter TC07_01
     *      atau: php artisan dusk --browse --filter test_step_1_warga_buat_laporan
     */
    public function test_step_1_tc07_01_warga_buat_laporan(): void
    {
        $warga = $this->getWarga();
        $wilayah = $this->getWilayahData();
        $fixtureFoto = __DIR__.'/fixtures/sample_kerusakan.jpg';

        $this->browse(function (Browser $browser) use ($warga, $wilayah, $fixtureFoto) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->assertSee('Lapor Kerusakan Infrastruktur')
                ->type('judul', 'Laporan Kerusakan Aspal Dago (Uji Step 1 / TC07-01 Dusk)')
                ->select('kategori_id', (string) $wilayah['kategori']->id)
                ->type('deskripsi_kondisi', 'Lubang jalan berdiameter sekitar 50cm dan cukup dalam di perempatan Dago, sangat rawan kecelakaan bagi pengendara.')
                ->select('#kecamatan_select', (string) $wilayah['kecamatan']->id)
                ->waitFor("#kelurahan_id option[value='{$wilayah['kelurahan']->id}']", 5)
                ->select('#kelurahan_id', (string) $wilayah['kelurahan']->id)
                ->type('@patokan-lokasi', 'Tepat di depan gerbang minimarket Dago')
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10)
                ->assertSee('berhasil dikirim')
                ->assertSee('INFRA-');

            // Ambil nomor tiket yang baru saja dibuat
            $laporanTerbaru = LaporanKerusakan::where('warga_id', $warga->id)->latest()->first();
            $this->assertNotNull($laporanTerbaru);
            $this->assertEquals('menunggu_verifikasi', $laporanTerbaru->status);

            echo "\n\n>>> [TC07-01 BERHASIL] Laporan berhasil dibuat dengan Nomor Tiket: {$laporanTerbaru->nomor_tiket}";
            echo "\n>>> Cek sekarang di localhost: http://127.0.0.1:8000/warga/laporan-saya\n\n";
        });
    }

    /**
     * TC07-02: Validasi Form Mandatori (Judul dan Deskripsi Kosong).
     * Perintah: php artisan dusk --browse --filter TC07_02
     */
    public function test_tc07_02_validasi_mandatory_fields_kosong(): void
    {
        $warga = $this->getWarga();

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor');

            echo "\n\n>>> [TC07-02 BERHASIL] Validasi mandatori berhasil mencegah form kosong disubmit!\n\n";
        });
    }

    /**
     * TC08-01: Tampilan Peta Leaflet & Koordinat Default Bandung (-6.917464, 107.619123).
     * Perintah: php artisan dusk --browse --filter TC08_01
     */
    public function test_tc08_01_warga_buka_form_dan_lihat_peta_leaflet(): void
    {
        $warga = $this->getWarga();

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->assertPresent('#leafletMap')
                ->assertPresent('#btnUseMyLocation')
                ->assertInputValue('#latitude', '-6.91746400')
                ->assertInputValue('#longitude', '107.61912300')
                ->assertSeeIn('@coord-display', '-6.91746400');

            echo "\n\n>>> [TC08-01 BERHASIL] Peta Leaflet dan koordinat default Kota Bandung termuat!\n\n";
        });
    }

    /**
     * TC09-01 / STEP 2: Ubah judul dan deskripsi laporan yang baru dibuat.
     * Perintah: php artisan dusk --browse --filter TC09_01
     *      atau: php artisan dusk --browse --filter test_step_2_warga_ubah_laporan
     */
    public function test_step_2_tc09_01_warga_ubah_laporan(): void
    {
        $warga = $this->getWarga();

        // Cari laporan aktif yang berstatus 'menunggu_verifikasi'
        $laporan = LaporanKerusakan::where('warga_id', $warga->id)
            ->where('status', 'menunggu_verifikasi')
            ->latest()
            ->first();

        // Jika belum ada, buat satu agar test bisa berjalan independen
        if (! $laporan) {
            $wilayah = $this->getWilayahData();
            $laporan = LaporanKerusakan::factory()->create([
                'warga_id' => $warga->id,
                'kategori_id' => $wilayah['kategori']->id,
                'kelurahan_id' => $wilayah['kelurahan']->id,
                'status' => 'menunggu_verifikasi',
                'judul' => 'Laporan Awal Siap Diubah',
                'deskripsi_kondisi' => 'Deskripsi sebelum diubah melalui uji Step 2.',
            ]);
        }

        $judulBaru = 'Laporan Kerusakan Aspal Dago [SUDAH DIUBAH - TC09-01 DUSK]';
        $deskripsiBaru = 'PEMBARUAN TC09-01: Lubang semakin melebar setelah hujan deras dan telah diberi tanda pembatas darurat oleh warga sekitar.';

        $this->browse(function (Browser $browser) use ($warga, $laporan, $judulBaru, $deskripsiBaru) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.edit', $laporan->id))
                ->waitFor('@input-judul', 5)
                ->assertSee($laporan->nomor_tiket)
                ->clear('judul')
                ->type('judul', $judulBaru)
                ->clear('deskripsi_kondisi')
                ->type('deskripsi_kondisi', $deskripsiBaru)
                ->click('@submit-btn')
                ->waitForText('Perubahan laporan kerusakan berhasil disimpan', 10)
                ->assertSee('Perubahan laporan kerusakan berhasil disimpan')
                ->assertSee($judulBaru);

            $laporan->refresh();
            $this->assertEquals($judulBaru, $laporan->judul);

            echo "\n\n>>> [TC09-01 BERHASIL] Laporan {$laporan->nomor_tiket} berhasil diubah!";
            echo "\n>>> Judul baru: {$laporan->judul}";
            echo "\n>>> Cek perubahan di localhost: http://127.0.0.1:8000/warga/laporan-saya\n\n";
        });
    }

    /**
     * TC09-04 / STEP 3: Batalkan laporan dengan mengisi modal alasan pembatalan.
     * Perintah: php artisan dusk --browse --filter TC09_04
     *      atau: php artisan dusk --browse --filter test_step_3_warga_batalkan_laporan
     */
    public function test_step_3_tc09_04_warga_batalkan_laporan(): void
    {
        $warga = $this->getWarga();

        // Cari laporan aktif yang berstatus 'menunggu_verifikasi'
        $laporan = LaporanKerusakan::where('warga_id', $warga->id)
            ->where('status', 'menunggu_verifikasi')
            ->latest()
            ->first();

        // Jika belum ada, buat satu agar test bisa berjalan independen
        if (! $laporan) {
            $wilayah = $this->getWilayahData();
            $laporan = LaporanKerusakan::factory()->create([
                'warga_id' => $warga->id,
                'kategori_id' => $wilayah['kategori']->id,
                'kelurahan_id' => $wilayah['kelurahan']->id,
                'status' => 'menunggu_verifikasi',
                'judul' => 'Laporan Awal Siap Dibatalkan',
                'deskripsi_kondisi' => 'Laporan untuk pengujian pembatalan Step 3.',
            ]);
        }

        $alasanBatal = 'Dibatalkan melalui Uji TC09-04 Dusk: Jalan sudah ditambal darurat secara mandiri oleh warga sekitar.';

        $this->browse(function (Browser $browser) use ($warga, $laporan, $alasanBatal) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@btn-open-cancel-modal', 5)
                ->assertSee($laporan->nomor_tiket)
                ->click('@btn-open-cancel-modal')
                ->waitFor('@cancel-modal', 3)
                ->assertSee('Batalkan Pengajuan Laporan?')
                ->type('@alasan-pembatalan', $alasanBatal)
                ->click('@btn-confirm-cancel')
                ->waitForLocation('/warga/laporan-saya', 10)
                ->assertSee('berhasil dibatalkan')
                ->assertSeeIn("@status-badge-{$laporan->id}", 'Dibatalkan');

            $laporan->refresh();
            $this->assertEquals('dibatalkan', $laporan->status);
            $this->assertEquals($alasanBatal, $laporan->alasan_pembatalan);

            echo "\n\n>>> [TC09-04 BERHASIL] Laporan {$laporan->nomor_tiket} berhasil dibatalkan!";
            echo "\n>>> Status sekarang: Dibatalkan";
            echo "\n>>> Alasan: {$laporan->alasan_pembatalan}";
            echo "\n>>> Cek badge Dibatalkan di localhost: http://127.0.0.1:8000/warga/laporan-saya\n\n";
        });
    }

    /**
     * TC09-11: Warga dapat melihat riwayat laporan miliknya di halaman "Laporan Saya".
     * Perintah: php artisan dusk --browse --filter TC09_11
     */
    public function test_tc09_11_warga_lihat_riwayat_laporan_saya(): void
    {
        $warga = $this->getWarga();

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.saya'))
                ->assertSee('Riwayat Laporan Saya')
                ->assertSee('INFRA-');

            echo "\n\n>>> [TC09-11 BERHASIL] Riwayat laporan warga tampil di localhost!\n\n";
        });
    }
}

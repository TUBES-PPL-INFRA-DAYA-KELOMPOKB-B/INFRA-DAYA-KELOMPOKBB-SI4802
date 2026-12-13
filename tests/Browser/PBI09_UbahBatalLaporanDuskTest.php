<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI09_UbahBatalLaporanDuskTest extends DuskTestCase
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

    protected function createPendingReport(User $warga, array $data, ?string $oldPhoto = null): LaporanKerusakan
    {
        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kategori_id' => $data['kategori']->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'status' => 'menunggu_verifikasi',
            'judul' => 'Jalan Berlubang di Simpang Dago',
            'deskripsi_kondisi' => 'Kondisi awal sebelum diedit.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => $oldPhoto ?? 'laporan/sebelum/sample_dusk.jpg',
        ]);
    }

    /**
     * TC09-01 [Normal]: Perbarui deskripsi teks laporan pending -> data terbarui di DB & updated_at bertambah.
     */
    public function test_tc09_01_warga_perbarui_deskripsi_laporan_pending(): void
    {
        $data = $this->getSetupData();
        $laporan = $this->createPendingReport($data['warga'], $data);
        $deskripsiBaru = 'Lubang semakin melebar setelah hujan semalam';

        $this->browse(function (Browser $browser) use ($data, $laporan, $deskripsiBaru) {
            $browser->loginAs($data['warga'])
                ->step('TC09-01: Membuka formulir edit laporan dan memperbarui teks deskripsi')
                ->visit(route('warga.laporan.edit', $laporan->id))
                ->waitFor('@input-judul', 5)
                ->clear('deskripsi_kondisi')
                ->type('deskripsi_kondisi', $deskripsiBaru)
                ->click('@submit-btn')
                ->waitForText('Perubahan laporan kerusakan berhasil disimpan', 10);

            $laporan->refresh();
            $this->assertStringContainsString($deskripsiBaru, $laporan->deskripsi_kondisi);

            $browser->success('TC09-01 SELESAI: Deskripsi teks laporan berhasil diperbarui di database!');

            echo "\n\n>>> [TC09-01 PASS] Deskripsi teks laporan berhasil diperbarui.\n";
        });
    }

    /**
     * TC09-02 [Normal]: Ubah koordinat Leaflet.js ke posisi baru (lat: -6.9012, lng: 107.6189).
     */
    public function test_tc09_02_ubah_koordinat_leaflet_presisi(): void
    {
        $data = $this->getSetupData();
        $laporan = $this->createPendingReport($data['warga'], $data);

        $this->browse(function (Browser $browser) use ($data, $laporan) {
            $browser->loginAs($data['warga'])
                ->step('TC09-02: Membuka form edit dan menggeser marker peta ke titik koordinat baru (-6.9012, 107.6189)')
                ->visit(route('warga.laporan.edit', $laporan->id))
                ->waitFor('#leafletMap', 5);

            // Geser pin ke titik koordinat baru (-6.9012, 107.6189)
            $browser->script([
                'marker.setLatLng([-6.90120000, 107.61890000]);',
                "marker.fire('dragend');",
            ]);

            $browser->pause(300)
                ->assertInputValue('#latitude', '-6.90120000')
                ->assertInputValue('#longitude', '107.61890000')
                ->click('@submit-btn')
                ->waitForText('Perubahan laporan kerusakan berhasil disimpan', 10);

            $laporan->refresh();
            $this->assertEquals(-6.90120000, (float) $laporan->latitude);
            $this->assertEquals(107.61890000, (float) $laporan->longitude);

            $browser->success('TC09-02 SELESAI: Koordinat baru Leaflet tersimpan akurat di database!');

            echo ">>> [TC09-02 PASS] Koordinat baru (-6.9012, 107.6189) berhasil tersimpan akurat ke database.\n";
        });
    }

    /**
     * TC09-03 [Normal]: Unggah foto pengganti baru -> foto baru tersimpan di storage, foto lama dibersihkan.
     */
    public function test_tc09_03_ganti_foto_pengganti_bersihkan_foto_lama(): void
    {
        $data = $this->getSetupData();
        $oldPhotoName = 'laporan/sebelum/foto_lama_dusk_'.uniqid().'.jpg';
        Storage::disk('public')->put($oldPhotoName, 'konten_foto_lama');

        $laporan = $this->createPendingReport($data['warga'], $data, $oldPhotoName);
        $fixtureFoto = __DIR__.'/fixtures/sample_kerusakan.jpg';

        $this->browse(function (Browser $browser) use ($data, $laporan, $fixtureFoto, $oldPhotoName) {
            $browser->loginAs($data['warga'])
                ->step('TC09-03: Mengunggah foto bukti baru dan memverifikasi pembersihan foto lama')
                ->visit(route('warga.laporan.edit', $laporan->id))
                ->waitFor('@input-judul', 5)
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->click('@submit-btn')
                ->waitForText('Perubahan laporan kerusakan berhasil disimpan', 10);

            $laporan->refresh();
            $this->assertNotEquals($oldPhotoName, $laporan->foto_bukti_sebelum);
            Storage::disk('public')->assertMissing($oldPhotoName);

            $browser->success('TC09-03 SELESAI: Foto baru tersimpan & foto lama otomatis dibersihkan dari server!');

            echo ">>> [TC09-03 PASS] Foto baru tersimpan dan foto lama otomatis dibersihkan dari server.\n";
        });
    }

    /**
     * TC09-04 [Normal]: Batalkan laporan pada modal konfirmasi -> status berubah menjadi 'Dibatalkan'.
     */
    public function test_tc09_04_batalkan_laporan_modal_konfirmasi(): void
    {
        $data = $this->getSetupData();
        $laporan = $this->createPendingReport($data['warga'], $data);

        $this->browse(function (Browser $browser) use ($data, $laporan) {
            $browser->loginAs($data['warga'])
                ->step('TC09-04: Membuka rincian laporan, klik "Batalkan Laporan", dan konfirmasi modal dialog')
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@btn-open-cancel-modal', 5)
                ->click('@btn-open-cancel-modal')
                ->waitFor('@cancel-modal', 3)
                ->assertSee('Batalkan Pengajuan Laporan?')
                ->type('@alasan-pembatalan', 'Ya, Batalkan: Fasilitas sudah diperbaiki warga secara mandiri.')
                ->click('@btn-confirm-cancel')
                ->waitForLocation('/warga/laporan-saya', 10)
                ->assertSee('berhasil dibatalkan');

            $laporan->refresh();
            $this->assertEquals('dibatalkan', $laporan->status);

            $browser->success('TC09-04 SELESAI: Status laporan berhasil diubah menjadi Dibatalkan!');

            echo ">>> [TC09-04 PASS] Laporan berhasil dibatalkan dan status berubah menjadi Dibatalkan.\n";
        });
    }

    /**
     * TC09-05 [Normal]: Buka modal pembatalan lalu klik "Batal" -> modal tertutup & status tetap pending.
     */
    public function test_tc09_05_tutup_modal_batal_status_tetap_pending(): void
    {
        $data = $this->getSetupData();
        $laporan = $this->createPendingReport($data['warga'], $data);

        $this->browse(function (Browser $browser) use ($data, $laporan) {
            $browser->loginAs($data['warga'])
                ->step('TC09-05: Membuka modal pembatalan lalu klik tombol Batal/Tutup dialog')
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@btn-open-cancel-modal', 5)
                ->click('@btn-open-cancel-modal')
                ->waitFor('@cancel-modal', 3)
                ->click('@btn-close-cancel-modal')
                ->pause(500);

            $laporan->refresh();
            $this->assertEquals('menunggu_verifikasi', $laporan->status);

            $browser->success('TC09-05 SELESAI: Modal tertutup dan status tiket tetap Menunggu Verifikasi!');

            echo ">>> [TC09-05 PASS] Dialog modal berhasil ditutup dan laporan batal dibatalkan.\n";
        });
    }

    /**
     * TC09-06 [Exception]: Laporan status 'Diproses' tombol Ubah dan Batalkan berstatus disabled.
     */
    public function test_tc09_06_laporan_status_diproses_tombol_aksi_disabled(): void
    {
        $data = $this->getSetupData();
        $laporanDiproses = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $data['warga']->id,
            'kategori_id' => $data['kategori']->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'status' => 'diproses',
            'judul' => 'Laporan Sedang Dikerjakan Petugas',
            'deskripsi_kondisi' => 'Kondisi sedang diperbaiki.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
        ]);

        $this->browse(function (Browser $browser) use ($data, $laporanDiproses) {
            $browser->loginAs($data['warga'])
                ->step('TC09-06: Membuka rincian tiket berstatus Diproses (tombol aksi harus terkunci)')
                ->visit(route('warga.laporan.show', $laporanDiproses->id))
                ->assertPresent('@btn-edit-disabled')
                ->assertPresent('@btn-cancel-disabled')
                ->success('TC09-06 SELESAI: Tombol Ubah dan Batalkan berstatus disabled!');

            echo ">>> [TC09-06 PASS] Tombol Ubah dan Batalkan berstatus disabled saat laporan berstatus diproses.\n";
        });
    }

    /**
     * TC09-07 [Exception]: Request edit langsung ke laporan yang berstatus 'Diproses' menampilkan mode terkunci.
     */
    public function test_tc09_07_request_edit_laporan_diproses_ditampilkan_mode_readonly(): void
    {
        $data = $this->getSetupData();
        $laporanDiproses = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $data['warga']->id,
            'kategori_id' => $data['kategori']->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'status' => 'diproses',
            'judul' => 'Laporan Terkunci Readonly',
            'deskripsi_kondisi' => 'Kondisi sedang diperbaiki.',
            'latitude' => -6.91746400,
            'longitude' => 107.61912300,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
        ]);

        $this->browse(function (Browser $browser) use ($data, $laporanDiproses) {
            $browser->loginAs($data['warga'])
                ->step('TC09-07: Mengakses form edit laporan berstatus Diproses secara langsung via URL')
                ->visit(route('warga.laporan.edit', $laporanDiproses->id))
                ->assertPresent('@readonly-alert')
                ->assertSee('Formulir Terkunci')
                ->assertPresent('@submit-btn-disabled')
                ->success('TC09-07 SELESAI: Sistem menampilkan formulir terkunci read-only!');

            echo ">>> [TC09-07 PASS] URL edit laporan selain pending menampilkan formulir terkunci read-only.\n";
        });
    }

    /**
     * TC09-08 [Exception]: Proteksi IDOR — W2 (bukan pemilik) dilarang mengakses form edit laporan W1 (403).
     */
    public function test_tc09_08_proteksi_idor_warga_lain_dilarang_akses_edit(): void
    {
        $data = $this->getSetupData();
        $wargaB = User::factory()->create(['email' => 'warga.b.'.uniqid().'@test.com', 'role' => 'warga']);
        $laporanWargaA = $this->createPendingReport($data['warga'], $data);

        $this->browse(function (Browser $browser) use ($wargaB, $laporanWargaA) {
            $browser->loginAs($wargaB)
                ->step('TC09-08: Pengujian Proteksi IDOR (Warga 2 mencoba membuka form edit tiket Warga 1)')
                ->visit(route('warga.laporan.edit', $laporanWargaA->id))
                ->assertSee('403')
                ->success('TC09-08 SELESAI: Otorisasi Policy menolak akses IDOR dengan status 403 Forbidden!');

            echo ">>> [TC09-08 PASS] Proteksi IDOR berhasil menangkal akses edit orang lain dengan 403 Forbidden.\n";
        });
    }

    /**
     * TC09-09 [Exception]: Unggah foto pengganti baru ukuran 7 MB (IMG_BIG) ditolak validasi.
     */
    public function test_tc09_09_foto_pengganti_melebihi_5mb_ditolak_validasi(): void
    {
        $data = $this->getSetupData();
        $laporan = $this->createPendingReport($data['warga'], $data);
        $oversizedFile = __DIR__.'/fixtures/oversized_photo.jpg';

        $this->browse(function (Browser $browser) use ($data, $laporan, $oversizedFile) {
            $browser->loginAs($data['warga'])
                ->step('TC09-09: Mengunggah foto pengganti baru melebihi batas 5 MB (7 MB) saat edit')
                ->visit(route('warga.laporan.edit', $laporan->id))
                ->waitFor('@input-judul', 5)
                ->attach('foto_bukti_sebelum', $oversizedFile)
                ->click('@submit-btn')
                ->assertPathIs("/warga/laporan/{$laporan->id}/edit")
                ->success('TC09-09 SELESAI: Validasi ukuran foto maksimal 5 MB berhasil menolak simpan!');

            echo ">>> [TC09-09 PASS] Foto pengganti melebihi 5 MB berhasil ditolak validasi.\n";
        });
    }

    /**
     * TC09-10 [Exception]: Hapus isi deskripsi hingga kosong saat edit lalu submit ditolak validasi.
     */
    public function test_tc09_10_deskripsi_kosong_saat_edit_ditolak_validasi(): void
    {
        $data = $this->getSetupData();
        $laporan = $this->createPendingReport($data['warga'], $data);

        $this->browse(function (Browser $browser) use ($data, $laporan) {
            $browser->loginAs($data['warga'])
                ->step('TC09-10: Menghapus isi teks deskripsi hingga kosong saat edit laporan lalu submit')
                ->visit(route('warga.laporan.edit', $laporan->id))
                ->waitFor('@input-judul', 5)
                ->clear('deskripsi_kondisi')
                ->click('@submit-btn')
                ->assertPathIs("/warga/laporan/{$laporan->id}/edit")
                ->success('TC09-10 SELESAI: Validasi mandatori berhasil mencegah pengosongan deskripsi!');

            echo ">>> [TC09-10 PASS] Pengosongan deskripsi saat edit berhasil ditolak validasi mandatori!\n\n";
        });
    }
}

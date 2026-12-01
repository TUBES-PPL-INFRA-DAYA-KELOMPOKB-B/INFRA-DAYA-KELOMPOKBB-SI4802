<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI07_PengajuanLaporanDuskTest extends DuskTestCase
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
     * TC07-01 [Normal]: Pengajuan Laporan Sukses dengan Foto Valid & Nomor Tiket Terbit.
     */
    public function test_tc07_01_warga_berhasil_kirim_laporan_valid_dan_terbit_nomor_tiket(): void
    {
        $data = $this->getSetupData();
        $fixtureFoto = __DIR__.'/fixtures/sample_kerusakan.jpg';

        $this->browse(function (Browser $browser) use ($data, $fixtureFoto) {
            $browser->loginAs($data['warga'])
                ->step('TC07-01: Membuka formulir pengajuan laporan kerusakan warga')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->step('Mengisi detail: Judul laporan, Kategori, dan Deskripsi kondisi')
                ->type('judul', 'Jalan Berlubang di Dekat Simpang Dago (Uji Dusk TC07-01)')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Terdapat lubang berdiameter 60cm yang membahayakan pengendara motor.')
                ->step('Memilih wilayah: Kecamatan Coblong dan Kelurahan Dago')
                ->select('#kecamatan_select', (string) $data['kecamatan']->id)
                ->waitFor("#kelurahan_id option[value='{$data['kelurahan']->id}']", 5)
                ->select('#kelurahan_id', (string) $data['kelurahan']->id)
                ->type('@patokan-lokasi', 'Depan minimarket Simpang Dago')
                ->step('Mengunggah berkas foto bukti kondisi fisik kerusakan (JPG)')
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->step('Menekan tombol Kirim Laporan dan menunggu penerbitan tiket')
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10)
                ->assertSee('berhasil dikirim')
                ->assertSee('INFRA-')
                ->success('TC07-01 SELESAI: Laporan berhasil terkirim dan nomor tiket INFRA terbit!');

            echo "\n\n>>> [TC07-01 PASS] Pengajuan laporan sukses dengan nomor tiket terbit.\n";
        });
    }

    /**
     * TC07-02 [Exception]: Validasi Kolom Mandatori Kosong (Judul & Deskripsi Kosong).
     */
    public function test_tc07_02_validasi_mandatory_judul_dan_deskripsi_kosong(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC07-02: Menguji submit form kosong tanpa judul dan deskripsi')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC07-02 SELESAI: Validasi mandatori berhasil mencegah form kosong disubmit!');

            echo ">>> [TC07-02 PASS] Validasi mandatori berhasil mencegah form kosong disubmit.\n";
        });
    }

    /**
     * TC07-03 [Exception]: Validasi Berkas Foto Bukti Wajib Diunggah.
     */
    public function test_tc07_03_validasi_foto_bukti_wajib_diunggah(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC07-03: Menguji submit form lengkap tanpa memilih berkas foto bukti')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->type('judul', 'Laporan Tanpa Melampirkan Foto')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Mencoba submit tanpa foto bukti kerusakan.')
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC07-03 SELESAI: Validasi mewajibkan foto bukti kerusakan agar record batal disimpan!');

            echo ">>> [TC07-03 PASS] Validasi berhasil mewajibkan unggahan foto bukti.\n";
        });
    }

    /**
     * TC07-04 [Exception]: Validasi Berkas Non-Gambar (PDF) Ditolak.
     */
    public function test_tc07_04_unggah_berkas_bukan_gambar_ditolak_validasi(): void
    {
        $data = $this->getSetupData();
        $invalidFile = __DIR__.'/fixtures/invalid_file.pdf';

        $this->browse(function (Browser $browser) use ($data, $invalidFile) {
            $browser->loginAs($data['warga'])
                ->step('TC07-04: Menguji unggahan berkas tidak diizinkan (.pdf bukan gambar)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->type('judul', 'Laporan Berkas PDF')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Mencoba unggah berkas bukan gambar.')
                ->attach('foto_bukti_sebelum', $invalidFile)
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC07-04 SELESAI: Validasi format berkas berhasil menolak ekstensi PDF!');

            echo ">>> [TC07-04 PASS] Berkas bukan gambar (PDF) berhasil ditolak validasi.\n";
        });
    }

    /**
     * TC07-05 [Exception]: Validasi Berkas Gambar Ukuran Melebihi 5 MB Ditolak.
     */
    public function test_tc07_05_unggah_berkas_foto_melebihi_5mb_ditolak_validasi(): void
    {
        $data = $this->getSetupData();
        $oversizedFile = __DIR__.'/fixtures/oversized_photo.jpg';

        $this->browse(function (Browser $browser) use ($data, $oversizedFile) {
            $browser->loginAs($data['warga'])
                ->step('TC07-05: Menguji unggahan berkas gambar dengan ukuran melampaui batas (5.5 MB)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->type('judul', 'Laporan Foto Sangat Besar')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Mencoba unggah berkas melebihi 5 MB.')
                ->attach('foto_bukti_sebelum', $oversizedFile)
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC07-05 SELESAI: Berkas foto melebihi batas 5 MB berhasil ditolak validasi!');

            echo ">>> [TC07-05 PASS] Foto melebihi 5 MB berhasil ditolak validasi.\n";
        });
    }

    /**
     * TC07-06 [Normal]: Dropdown Berjenjang Kecamatan Memuat Daftar Kelurahan Terkait.
     */
    public function test_tc07_06_dropdown_dinamis_kecamatan_memuat_kelurahan(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC07-06: Menguji dropdown dinamis kecamatan Coblong memuat daftar kelurahan Dago via AJAX')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#kecamatan_select', 5)
                ->select('#kecamatan_select', (string) $data['kecamatan']->id)
                ->waitFor("#kelurahan_id option[value='{$data['kelurahan']->id}']", 5)
                ->assertPresent("#kelurahan_id option[value='{$data['kelurahan']->id}']")
                ->success('TC07-06 SELESAI: Dropdown kelurahan aktif dan memuat wilayah milik Coblong!');

            echo ">>> [TC07-06 PASS] Dropdown kelurahan aktif memuat wilayah milik kecamatan terpilih.\n";
        });
    }

    /**
     * TC07-07 [Exception]: Integritas Wilayah Mencegah Nilai Kelurahan Tidak Valid.
     */
    public function test_tc07_07_integritas_wilayah_server_menolak_kelurahan_tidak_valid(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC07-07: Menguji pengiriman payload manipulasi kelurahan_id tidak valid (99999)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#kelurahan_id', 5);

            // Manipulasi nilai kelurahan_id menggunakan JavaScript ke ID invalid 99999
            $browser->script("document.getElementById('kelurahan_id').innerHTML += '<option value=\"99999\" selected>Invalid</option>';");

            $browser->type('judul', 'Uji Manipulasi ID Wilayah')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Uji integritas data wilayah.')
                ->attach('foto_bukti_sebelum', __DIR__.'/fixtures/sample_kerusakan.jpg')
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC07-07 SELESAI: Server menolak integritas data wilayah dan membatalkan transaksi!');

            echo ">>> [TC07-07 PASS] Integritas server berhasil menolak kelurahan_id tidak valid.\n";
        });
    }

    /**
     * TC07-08 [Exception]: Pengguna Tamu (Guest) Ditolak & Dialihkan ke Halaman Login.
     */
    public function test_tc07_08_pengguna_guest_tanpa_login_dialihkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->step('TC07-08: Pengguna tamu tanpa login mencoba mengakses formulir /warga/lapor')
                ->driver->manage()->deleteAllCookies();
            $browser->visit(route('warga.laporan.create'))
                ->assertPathIs('/login')
                ->assertSee('Masuk')
                ->success('TC07-08 SELESAI: Pengguna tamu berhasil dicegat dan dialihkan ke login!');

            echo ">>> [TC07-08 PASS] Pengguna tanpa login dialihkan ke halaman login.\n";
        });
    }

    /**
     * TC07-09 [Exception]: Akun Non-Warga (Admin) Dilarang Mengakses Form Laporan Warga (403).
     */
    public function test_tc07_09_non_warga_admin_dilarang_akses_form_lapor_403(): void
    {
        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->step('TC07-09: Akun Admin dinas mencoba mengakses formulir pengaduan warga')
                ->visit(route('warga.laporan.create'))
                ->assertSee('403')
                ->success('TC07-09 SELESAI: Otorisasi middleware menolak akses admin dengan status 403 Forbidden!');

            echo ">>> [TC07-09 PASS] Non-warga ditolak dengan respons 403 Forbidden.\n";
        });
    }

    /**
     * TC07-10 [Security]: Sanitasi Input XSS Membersihkan Tag HTML / Script Berbahaya.
     */
    public function test_tc07_10_sanitasi_form_mencegah_xss_html_script_disimpan(): void
    {
        $data = $this->getSetupData();
        $fixtureFoto = __DIR__.'/fixtures/sample_kerusakan.jpg';

        $this->browse(function (Browser $browser) use ($data, $fixtureFoto) {
            $browser->loginAs($data['warga'])
                ->step('TC07-10: Menguji sanitasi form terhadap serangan XSS (tag script pada judul)')
                ->visit(route('warga.laporan.create'))
                ->type('judul', "<script>alert('xss')</script>Jalan Ambles di Dago")
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Deskripsi dengan tag aman dan sanitasi xss.')
                ->select('#kecamatan_select', (string) $data['kecamatan']->id)
                ->waitFor("#kelurahan_id option[value='{$data['kelurahan']->id}']", 5)
                ->select('#kelurahan_id', (string) $data['kelurahan']->id)
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10);

            $laporan = LaporanKerusakan::latest()->first();
            $this->assertNotNull($laporan);
            $this->assertStringNotContainsString("<script>", $laporan->judul);

            $browser->success('TC07-10 SELESAI: Tag script HTML berbahaya berhasil dibersihkan otomatis!');

            echo ">>> [TC07-10 PASS] Sanitasi XSS berhasil membersihkan script berbahaya!\n\n";
        });
    }
}

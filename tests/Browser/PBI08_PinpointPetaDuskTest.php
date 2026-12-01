<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI08_PinpointPetaDuskTest extends DuskTestCase
{
    protected function getSetupData(): array
    {
        $kecamatanCoblong = Kecamatan::firstOrCreate(
            ['nama_kecamatan' => 'Coblong'],
            ['kode_kecamatan' => '32.73.06']
        );

        $kelurahanDago = Kelurahan::firstOrCreate(
            ['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatanCoblong->id],
            ['kode_kelurahan' => '32.73.06.1001']
        );

        $kecamatanSumur = Kecamatan::firstOrCreate(
            ['nama_kecamatan' => 'Sumur Bandung'],
            ['kode_kecamatan' => '32.73.02']
        );

        $kelurahanBraga = Kelurahan::firstOrCreate(
            ['nama_kelurahan' => 'Braga', 'kecamatan_id' => $kecamatanSumur->id],
            ['kode_kelurahan' => '32.73.02.1001']
        );

        $kategori = KategoriInfrastruktur::first()
            ?? KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Raya / Trotoar', 'bobot_prioritas' => 3]);

        $warga = User::where('email', 'warga@bandung.go.id')->first()
            ?? User::factory()->create(['name' => 'Warga Pelapor', 'email' => 'warga@bandung.go.id', 'role' => 'warga']);

        return compact('kecamatanCoblong', 'kelurahanDago', 'kecamatanSumur', 'kelurahanBraga', 'kategori', 'warga');
    }

    /**
     * TC08-01 [Normal]: Drag marker ke koordinat LOC_DAGO terisi otomatis pada field latitude & longitude.
     */
    public function test_tc08_01_pilih_dago_dan_geser_marker_ke_loc_dago(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-01: Menggeser penanda merah pada peta Leaflet ke koordinat Simpang Dago (LOC_DAGO)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5);

            // Simulasikan drag marker ke LOC_DAGO (-6.88540000, 107.61360000)
            $browser->script([
                'marker.setLatLng([-6.88540000, 107.61360000]);',
                "marker.fire('dragend');",
            ]);

            $browser->pause(300)
                ->assertInputValue('#latitude', '-6.88540000')
                ->assertInputValue('#longitude', '107.61360000')
                ->assertSeeIn('@coord-display', '-6.88540000')
                ->success('TC08-01 SELESAI: Latitude & Longitude terisi otomatis presisi (-6.8854, 107.6136)!');

            echo "\n\n>>> [TC08-01 PASS] Drag marker ke LOC_DAGO berhasil mengisi koordinat otomatis (-6.88540000, 107.61360000).\n";
        });
    }

    /**
     * TC08-02 [Normal]: Ubah dropdown ke Kelurahan Braga -> kanvas peta otomatis bergeser memusat ke Braga.
     */
    public function test_tc08_02_ubah_dropdown_ke_braga_peta_pan_memusat(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-02: Mengubah dropdown wilayah ke Kelurahan Braga (uji pan animation kanvas peta)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#kecamatan_select', 5)
                ->select('#kecamatan_select', (string) $data['kecamatanSumur']->id)
                ->waitFor("#kelurahan_id option[value='{$data['kelurahanBraga']->id}']", 5)
                ->select('#kelurahan_id', (string) $data['kelurahanBraga']->id);

            $browser->pause(500)
                ->assertInputValue('#latitude', '-6.91746400')
                ->assertInputValue('#longitude', '107.60981000')
                ->success('TC08-02 SELESAI: Peta otomatis meluncur memusat ke wilayah Braga (-6.9174, 107.6098)!');

            echo ">>> [TC08-02 PASS] Kanvas peta otomatis bergeser memusat ke wilayah Braga (-6.91746400, 107.60981000).\n";
        });
    }

    /**
     * TC08-03 [Normal]: Klik tombol "Gunakan GPS Saya" (izin allow) -> marker berpindah & koordinat terisi.
     */
    public function test_tc08_03_klik_gunakan_gps_akses_allow_marker_berpindah(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-03: Menekan tombol "Gunakan GPS Saya" dan mengizinkan izin akses lokasi browser')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#btnUseMyLocation', 5);

            // Mock geolokasi browser allow dengan koordinat fisik perangkat pengguna
            $browser->script("
                navigator.geolocation.getCurrentPosition = function(success, error) {
                    success({
                        coords: {
                            latitude: -6.89500000,
                            longitude: 107.62500000,
                            accuracy: 10
                        }
                    });
                };
            ");

            $browser->click('#btnUseMyLocation')
                ->pause(500)
                ->assertInputValue('#latitude', '-6.89500000')
                ->assertInputValue('#longitude', '107.62500000')
                ->success('TC08-03 SELESAI: Marker berhasil berpindah ke koordinat fisik GPS perangkat!');

            echo ">>> [TC08-03 PASS] Geolokasi allow berhasil memindahkan marker ke lokasi GPS pengguna.\n";
        });
    }

    /**
     * TC08-04 [Exception]: Form submit tanpa koordinat (latitude = NULL, longitude = NULL) ditolak.
     */
    public function test_tc08_04_submit_tanpa_koordinat_ditolak(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-04: Menguji submit laporan lengkap namun titik koordinat peta dikosongkan (NULL)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#latitude', 5);

            // Kosongkan koordinat
            $browser->script("document.getElementById('latitude').value = ''; document.getElementById('longitude').value = '';");

            $browser->type('judul', 'Laporan Tanpa Koordinat')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Mencoba submit tanpa koordinat valid.')
                ->attach('foto_bukti_sebelum', __DIR__.'/fixtures/sample_kerusakan.jpg')
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC08-04 SELESAI: Sistem menolak submit; titik koordinat peta wajib ditentukan!');

            echo ">>> [TC08-04 PASS] Submit tanpa titik koordinat berhasil ditolak sistem.\n";
        });
    }

    /**
     * TC08-05 [Exception]: Klik "Gunakan GPS Saya" lalu izin denied -> muncul notifikasi & peta tetap aktif.
     */
    public function test_tc08_05_klik_gps_izin_ditolak_muncul_notifikasi_peta_tetap_aktif(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-05: Menekan tombol "Gunakan GPS Saya" lalu menolak (block) izin browser')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#btnUseMyLocation', 5);

            // Mock geolokasi browser denied (PERMISSION_DENIED code 1)
            $browser->script("
                window.lastAlertMessage = '';
                window.alert = function(msg) { window.lastAlertMessage = msg; };
                navigator.geolocation.getCurrentPosition = function(success, error) {
                    error({ code: 1, PERMISSION_DENIED: 1, message: 'User denied geolocation' });
                };
            ");

            $browser->click('#btnUseMyLocation')
                ->pause(300);

            // Verifikasi notifikasi penolakan izin muncul
            $alertMsg = $browser->script("return window.lastAlertMessage;")[0] ?? '';
            $this->assertStringContainsString('Izin lokasi tidak diberikan', $alertMsg);

            // Verifikasi peta tetap aktif dan marker masih dapat digeser manual
            $browser->script([
                'marker.setLatLng([-6.88540000, 107.61360000]);',
                "marker.fire('dragend');",
            ]);

            $browser->pause(300)
                ->assertInputValue('#latitude', '-6.88540000')
                ->success('TC08-05 SELESAI: Notifikasi penolakan izin muncul & peta tetap aktif manual!');

            echo ">>> [TC08-05 PASS] Penolakan izin geolokasi memunculkan notifikasi dan peta tetap aktif manual.\n";
        });
    }

    /**
     * TC08-06 [Exception]: Payload POST dengan koordinat di luar wilayah (LOC_LUAR) ditolak sistem.
     */
    public function test_tc08_06_payload_post_koordinat_luar_wilayah_ditolak(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-06: Mengirimkan titik koordinat di luar batas wilayah Kota Bandung (Jakarta)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#latitude', 5);

            // Koordinat LOC_LUAR di luar Kota Bandung (misal Jakarta: -6.20000000, 106.81666600)
            $browser->script("document.getElementById('latitude').value = '-6.20000000'; document.getElementById('longitude').value = '106.81666600';");

            $browser->type('judul', 'Laporan Titik di Luar Bandung')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Mencoba submit koordinat luar Bandung.')
                ->attach('foto_bukti_sebelum', __DIR__.'/fixtures/sample_kerusakan.jpg')
                ->click('@submit-btn')
                ->assertPathIs('/warga/lapor')
                ->success('TC08-06 SELESAI: Validasi batas wilayah Kota Bandung berhasil menolak koordinat luar!');

            echo ">>> [TC08-06 PASS] Koordinat di luar batas wilayah Kota Bandung ditolak sistem.\n";
        });
    }

    /**
     * TC08-07 [Normal]: Form valid dengan koordinat LOC_DAGO tersimpan presisi di tabel laporan_kerusakan.
     */
    public function test_tc08_07_kirim_laporan_koordinat_loc_dago_tersimpan_presisi(): void
    {
        $data = $this->getSetupData();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($data['warga'])
                ->step('TC08-07: Mengirimkan laporan valid dengan koordinat presisi Simpang Dago (-6.8854, 107.6136)')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#latitude', 5);

            // Koordinat LOC_DAGO (-6.88540000, 107.61360000)
            $browser->script("document.getElementById('latitude').value = '-6.88540000'; document.getElementById('longitude').value = '107.61360000';");

            $browser->type('judul', 'Laporan Kerusakan Aspal Dago Presisi')
                ->select('kategori_id', (string) $data['kategori']->id)
                ->type('deskripsi_kondisi', 'Titik kerusakan tepat di simpang Dago.')
                ->select('#kecamatan_select', (string) $data['kecamatanCoblong']->id)
                ->waitFor("#kelurahan_id option[value='{$data['kelurahanDago']->id}']", 5)
                ->select('#kelurahan_id', (string) $data['kelurahanDago']->id)
                ->attach('foto_bukti_sebelum', __DIR__.'/fixtures/sample_kerusakan.jpg')
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10);

            $laporan = LaporanKerusakan::latest()->first();
            $this->assertNotNull($laporan);
            $this->assertEquals(-6.88540000, (float) $laporan->latitude);
            $this->assertEquals(107.61360000, (float) $laporan->longitude);

            $browser->success('TC08-07 SELESAI: Nilai koordinat tersimpan presisi 8 desimal di database!');

            echo ">>> [TC08-07 PASS] Nilai koordinat LOC_DAGO tersimpan presisi di database laporan_kerusakan!\n\n";
        });
    }
}

<?php

namespace Tests\Browser\PBI22;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_08_ResponsDataPetaTidakMuatPrivasiPelaporTest extends DuskTestCase
{
    // TC22-08 / AC22-11: Memastikan respons data peta dan tampilan browser tidak memuat data pribadi pelapor (nama, email, warga_id/user_id)
    public function test_tc22_08_respons_data_peta_tidak_memuat_data_pribadi_pelapor(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create([
            'name' => 'Warga Privasi TC2208 '.uniqid(),
            'email' => 'privasi.tc2208.'.uniqid().'@example.test',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $tiket = 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji Privasi Data Peta '.uniqid(),
            'deskripsi_kondisi' => 'Pengujian agar data pribadi pelapor tidak terekspos.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        $this->browse(function (Browser $browser) use ($laporan, $warga) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 2: Memeriksa respons JSON endpoint /api/peta-publik/markers');
            $browser->pause(300);

            $apiResult = $browser->script(<<<JS
                const xhr = new XMLHttpRequest();
                xhr.open('GET', '/api/peta-publik/markers?search=' + encodeURIComponent('{$laporan->nomor_tiket}'), false);
                xhr.send(null);
                return { status: xhr.status, body: xhr.responseText };
            JS);

            $this->assertEquals(200, $apiResult[0]['status'] ?? 0);
            $rawBody = $apiResult[0]['body'] ?? '';
            $json = json_decode($rawBody, true);

            $this->assertTrue($json['success'] ?? false);
            $this->assertNotEmpty($json['data']);

            $firstItem = $json['data'][0];
            $this->assertArrayNotHasKey('warga_id', $firstItem);
            $this->assertArrayNotHasKey('user_id', $firstItem);
            $this->assertArrayNotHasKey('email', $firstItem);
            $this->assertArrayNotHasKey('nama_pelapor', $firstItem);
            $this->assertStringNotContainsString($warga->name, $rawBody);
            $this->assertStringNotContainsString($warga->email, $rawBody);

            $browser->showHud('Step 3: Memverifikasi halaman peta tidak menampilkan identitas pribadi pelapor');
            $browser->assertDontSee($warga->name)
                ->assertDontSee($warga->email);
        });
    }
}

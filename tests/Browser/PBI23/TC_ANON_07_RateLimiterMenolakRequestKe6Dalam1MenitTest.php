<?php

namespace Tests\Browser\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_ANON_07_RateLimiterMenolakRequestKe6Dalam1MenitTest extends DuskTestCase
{
    /**
     * TC-ANON-07 (Exception):
     * GUEST1 melakukan pengiriman berulang kali dalam 1 menit hingga terkena Rate Limiter
     * (HTTP 429 Too Many Requests; throttle:10,1 pada routes/web.php).
     */
    public function test_tc_anon_07_rate_limiter_menolak_pengiriman_berulang(): void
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
            ?? KategoriInfrastruktur::create([
                'nama_kategori' => 'Jalan Raya / Trotoar',
                'deskripsi' => 'Kerusakan jalan dan trotoar',
                'bobot_prioritas' => 3,
            ]);

        $fixtureFoto = dirname(__DIR__).'/fixtures/sample_kerusakan.jpg';

        $this->browse(function (Browser $browser) use ($kecamatan, $kelurahan, $kategori, $fixtureFoto) {
            for ($i = 1; $i <= 11; $i++) {
                $browser->logout()
                    ->step("TC-ANON-07: Mengirim laporan berulang ke-{$i} dari 11")
                    ->visit(route('warga.laporan.create'))
                    ->waitFor('#leafletMap', 5)
                    ->typeSlowly('judul', "Uji Rate Limit Dusk #{$i}", 40)
                    ->select('kategori_id', (string) $kategori->id)
                    ->typeSlowly('deskripsi_kondisi', 'Pengujian batas pengiriman laporan berulang.', 40)
                    ->select('#kecamatan_select', (string) $kecamatan->id)
                    ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                    ->select('#kelurahan_id', (string) $kelurahan->id)
                    ->attach('foto_bukti_sebelum', $fixtureFoto)
                    ->click('@submit-btn');

                if ($i === 11) {
                    $browser->waitForText('429', 5)
                        ->assertSee('429')
                        ->success('TC-ANON-07 SELESAI: Request ke-11 ditolak HTTP 429 Too Many Requests.');
                } else {
                    $browser->waitForText('berhasil dikirim', 10);
                }
            }
        });
    }
}

<?php

namespace Tests\Browser\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_ANON_06_SanitasiXssPadaJudulDanDeskripsiTest extends DuskTestCase
{
    /**
     * TC-ANON-06 (Exception):
     * GUEST1 mengisi kolom judul dan deskripsi dengan tag `<script>alert('xss')</script>`
     * lalu mengirim laporan; tag `<script>` dibersihkan dan tidak dieksekusi di browser.
     */
    public function test_tc_anon_06_sanitasi_xss_pada_judul_dan_deskripsi(): void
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
            $browser->logout()
                ->step('TC-ANON-06: Mengirimkan payload XSS <script> pada judul dan deskripsi')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->typeSlowly('judul', "<script>alert('xss')</script>Trotoar amblas", 70)
                ->select('kategori_id', (string) $kategori->id)
                ->typeSlowly('deskripsi_kondisi', "<script>alert('xss')</script>Trotoar amblas di depan halte.", 60)
                ->select('#kecamatan_select', (string) $kecamatan->id)
                ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                ->select('#kelurahan_id', (string) $kelurahan->id)
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10)
                ->assertSee('Trotoar amblas')
                ->assertDontSee("<script>alert('xss')</script>")
                ->success('TC-ANON-06 SELESAI: Tag <script> dibersihkan dan tidak dieksekusi.');
        });
    }
}

<?php

namespace Tests\Browser\PBI24;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class AC24_04_UlasanXssTidakDieksekusiSaatDitampilkanTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // AC24-04: Ulasan berisi tag <script> dibersihkan / di-escape dan tidak dieksekusi di browser
    public function test_ac24_04_ulasan_xss_tidak_dieksekusi_saat_ditampilkan(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $lapDone = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji AC24-04 '.uniqid(),
            'deskripsi_kondisi' => 'Perbaikan jalan telah selesai.',
            'latitude' => -6.89200000,
            'longitude' => 107.61800000,
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/after.jpg',
            'selesai_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($warga, $lapDone) {
            $browser->visualLogin($warga)
                ->step('AC24-04: Mengisi ulasan dengan payload XSS <script>')
                ->visit(route('warga.laporan.show', $lapDone->id))
                ->waitFor('@rating-star-5', 5)
                ->click('@rating-star-5')
                ->typeSlowly('@input-komentar', "<script>window.__xssPbi24=true;</script>Jalan sudah mulus.", 60)
                ->click('@btn-submit-umpan-balik')
                ->waitFor('@umpan-balik-success-modal', 10)
                ->click('@btn-tutup-modal-umpan-balik')
                ->waitFor('@umpan-balik-readonly', 5)
                ->assertSee('Jalan sudah mulus.');

            $xssExecuted = $browser->script('return Boolean(window.__xssPbi24);')[0] ?? false;
            $this->assertFalse($xssExecuted);
            $browser->success('AC24-04 SELESAI: Script XSS tidak dieksekusi di browser.');
        });
    }
}

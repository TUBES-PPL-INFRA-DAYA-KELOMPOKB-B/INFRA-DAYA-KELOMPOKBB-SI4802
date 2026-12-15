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

class TC24_02_KirimTanpaMemilihBintangGagalValidasiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC24-02 / AC24-03: Tanpa memilih bintang langsung klik kirim -> gagal dengan pesan "Skor rating wajib diisi"
    public function test_tc24_02_kirim_tanpa_memilih_bintang_gagal_validasi(): void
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
            'judul' => 'Uji TC24-02 '.uniqid(),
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
                ->step('TC24-02: Membuka form penilaian tanpa memilih bintang')
                ->visit(route('warga.laporan.show', $lapDone->id))
                ->waitFor('@btn-submit-umpan-balik', 5)
                ->typeSlowly('@input-komentar', 'Baik', 80)
                ->step('Mengklik Kirim Penilaian tanpa rating bintang')
                ->click('@btn-submit-umpan-balik')
                ->waitForText('Skor rating wajib diisi', 5)
                ->assertSee('Skor rating wajib diisi')
                ->success('TC24-02 SELESAI: Validasi menolak pengiriman tanpa skor rating.');
        });

        $this->assertDatabaseMissing('umpan_balik', [
            'laporan_id' => $lapDone->id,
        ]);
    }
}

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

class TC24_01_WargaKirimRating5DanUlasanTampilModalReadonlyTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC24-01 / AC24-06, AC24-07: Pilih 5 bintang, isi ulasan, kirim penilaian -> tersimpan di DB, modal sukses tampil, tampilan read-only "Sudah Dinilai"
    public function test_tc24_01_warga_kirim_rating_5_dan_ulasan_tampil_modal_dan_readonly(): void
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
            'judul' => 'Uji TC24-01 '.uniqid(),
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
                ->step('TC24-01: Membuka detail laporan selesai dan memeriksa panel hasil perbaikan')
                ->visit(route('warga.laporan.show', $lapDone->id))
                ->waitFor('@rating-star-5', 5)
                ->assertSee('Hasil Dokumentasi Perbaikan')
                ->step('Memilih 5 bintang dan mengetikkan ulasan kepuasan')
                ->mouseover('@rating-star-5')
                ->click('@rating-star-5')
                ->typeSlowly('@input-komentar', 'Perbaikan jalan cepat dan rapi, terima kasih!', 70)
                ->step('Mengirim penilaian dan menunggu modal sukses')
                ->click('@btn-submit-umpan-balik')
                ->waitFor('@umpan-balik-success-modal', 10)
                ->assertSee('Terima kasih atas penilaian Anda terhadap pelayanan kami!')
                ->click('@btn-tutup-modal-umpan-balik')
                ->waitFor('@umpan-balik-readonly', 5)
                ->assertSee('Sudah Dinilai')
                ->assertSee('5 dari 5 Bintang')
                ->assertSee('Perbaikan jalan cepat dan rapi, terima kasih!')
                ->assertMissing('@btn-submit-umpan-balik')
                ->success('TC24-01 SELESAI: Rating & ulasan tersimpan dan tampil read-only.');
        });

        $this->assertDatabaseHas('umpan_balik', [
            'laporan_id' => $lapDone->id,
            'warga_id' => $warga->id,
            'skor_rating' => 5,
            'ulasan' => 'Perbaikan jalan cepat dan rapi, terima kasih!',
        ]);
    }
}

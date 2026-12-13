<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class PBI24UmpanBalikTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc24_01_sampai_tc24_04_alur_rating_dan_ulasan_pbi24(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::first() ?? Kecamatan::create(['kode_kecamatan' => '32.73.96', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::first() ?? Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '3273961001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Rusak', 'deskripsi' => 'Uji', 'bobot_prioritas' => 2]);

        $lapDone = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261213-9501',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji PBI24 Selesai',
            'deskripsi_kondisi' => 'Perbaikan selesai.',
            'latitude' => -6.8920000,
            'longitude' => 107.6180000,
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/after.jpg',
            'selesai_at' => now(),
        ]);

        $lapPending = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261213-9502',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji PBI24 Pending',
            'deskripsi_kondisi' => 'Menunggu verifikasi.',
            'latitude' => -6.8920000,
            'longitude' => 107.6180000,
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($warga, $lapDone, $lapPending) {
                $browser->maximize()
                    ->visualLogin($warga)
                    // TC24-04: laporan pending tidak menampilkan form penilaian
                    ->visit(route('warga.laporan.show', $lapPending->id))
                    ->assertMissing('@btn-submit-umpan-balik')
                    // TC24-02: kirim tanpa bintang ditolak
                    ->visit(route('warga.laporan.show', $lapDone->id))
                    ->assertSee('Hasil Dokumentasi Perbaikan')
                    ->typeSlowly('@input-komentar', 'Baik', 60)
                    ->click('@btn-submit-umpan-balik')
                    ->waitForText('Skor rating wajib diisi')
                    ->assertSee('Skor rating wajib diisi')
                    // TC24-01: rating 5 + ulasan valid tersimpan, modal sukses tampil, form berubah Sudah Dinilai
                    ->click('@rating-star-5')
                    ->typeSlowly('@input-komentar', 'Perbaikan jalan cepat dan rapi, terima kasih!', 60)
                    ->click('@btn-submit-umpan-balik')
                    ->waitFor('@umpan-balik-success-modal')
                    ->assertSee('Terima kasih atas penilaian Anda terhadap pelayanan kami!')
                    ->click('@btn-tutup-modal-umpan-balik')
                    ->waitFor('@umpan-balik-readonly')
                    ->assertSee('Sudah Dinilai')
                    ->assertSee('5 dari 5 Bintang')
                    ->assertSee('Perbaikan jalan cepat dan rapi, terima kasih!')
                    ->assertMissing('@btn-submit-umpan-balik');
            });

            $this->assertDatabaseHas('umpan_balik', [
                'laporan_id' => $lapDone->id,
                'warga_id' => $warga->id,
                'skor_rating' => 5,
                'ulasan' => 'Perbaikan jalan cepat dan rapi, terima kasih!',
            ]);
            $this->assertEquals(1, UmpanBalik::where('laporan_id', $lapDone->id)->count());
        } finally {
            $lapDone->delete();
            $lapPending->delete();
        }
    }
}

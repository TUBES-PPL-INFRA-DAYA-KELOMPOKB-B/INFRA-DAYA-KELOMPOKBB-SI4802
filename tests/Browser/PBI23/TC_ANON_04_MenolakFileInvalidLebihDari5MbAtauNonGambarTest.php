<?php

namespace Tests\Browser\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_ANON_04_MenolakFileInvalidLebihDari5MbAtauNonGambarTest extends DuskTestCase
{
    /**
     * TC-ANON-04 (Exception):
     * GUEST1 mengisi kolom teks dengan lengkap lalu mengunggah file bukan gambar (.pdf).
     */
    public function test_tc_anon_04_menolak_file_invalid_non_gambar(): void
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

        $tempPdf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dusk_invalid_test.pdf';
        file_put_contents($tempPdf, '%PDF-1.4 invalid file for dusk test');

        try {
            $this->browse(function (Browser $browser) use ($kecamatan, $kelurahan, $kategori, $tempPdf) {
                $browser->logout()
                    ->step('TC-ANON-04: Mengisi form lengkap lalu mengunggah file non-gambar (.pdf)')
                    ->visit(route('warga.laporan.create'))
                    ->waitFor('#leafletMap', 5)
                    ->typeSlowly('judul', 'Uji File Invalid Dusk', 80)
                    ->select('kategori_id', (string) $kategori->id)
                    ->typeSlowly('deskripsi_kondisi', 'Deskripsi valid untuk uji unggah file PDF.', 60)
                    ->select('#kecamatan_select', (string) $kecamatan->id)
                    ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                    ->select('#kelurahan_id', (string) $kelurahan->id)
                    ->step('Mengunggah file .pdf dan menekan Kirim Laporan')
                    ->attach('foto_bukti_sebelum', $tempPdf)
                    ->click('@submit-btn')
                    ->waitForText('gambar', 5)
                    ->assertPathIs('/warga/lapor')
                    ->success('TC-ANON-04 SELESAI: Unggahan file non-gambar ditolak validasi.');
            });
        } finally {
            @unlink($tempPdf);
        }
    }
}

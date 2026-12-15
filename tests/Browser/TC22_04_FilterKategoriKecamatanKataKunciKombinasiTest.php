<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_04_FilterKategoriKecamatanKataKunciKombinasiTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-04 / AC22-06: Pilih Kategori, Kecamatan, dan ketik kata kunci (AND) -> hanya marker yang memenuhi ketiganya tampil
    public function test_tc22_04_filter_kategori_kecamatan_kata_kunci_kombinasi(): void
    {
        $prefix = 'KOMB-'.uniqid();
        $data = $this->seedDasar($prefix);

        // Tambah 1 laporan di kecA & katA dengan kata kunci berbeda agar teruji kombinasi AND
        LaporanKerusakan::factory()->selesai()->create([
            'warga_id' => $data['warga']->id,
            'kelurahan_id' => $data['kelA']->id,
            'kategori_id' => $data['katA']->id,
            'judul' => "{$prefix} Lainnya",
            'latitude' => -6.89000000,
            'longitude' => 107.61100000,
        ]);

        $this->browse(function (Browser $browser) use ($data, $prefix) {
            $this->bukaPetaPublik($browser);
            $this->lihat($browser);

            $browser->select('@filter-kategori', (string) $data['katA']->id);
            $this->tungguTitikDiperbarui($browser);
            $this->lihat($browser);

            $browser->select('@filter-kecamatan', (string) $data['kecB']->id);
            $this->tungguTitikDiperbarui($browser);
            $this->lihat($browser);

            $browser->type('@filter-search', "{$prefix} Selesai Target");
            $this->tungguTitikDiperbarui($browser, 1);
            $this->lihat($browser);

            $this->assertSame(1, $this->bacaJumlahTitik($browser));
            $this->assertSame(1, $this->hitungMarker($browser));
            $this->assertSame(1, $this->hitungMarker($browser, 'selesai'));
        });
    }
}

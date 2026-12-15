<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_05_ResetFilterMengembalikanSemuaMarkerTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-05 / AC22-08: Setelah filter aktif lewat UI, klik Reset Filter mengembalikan semua filter default dan menampilkan semua marker
    public function test_tc22_05_reset_filter_mengembalikan_semua_marker(): void
    {
        $data = $this->seedDasar('TC22-05');
        $expectedTotal = min(500, LaporanKerusakan::count());

        $this->browse(function (Browser $browser) use ($data, $expectedTotal) {
            $this->bukaPetaPublik($browser);
            $this->lihat($browser);

            $browser->select('@filter-status', 'selesai');
            $this->tungguTitikDiperbarui($browser);
            $this->lihat($browser);

            $browser->select('@filter-kategori', (string) $data['katA']->id);
            $this->tungguTitikDiperbarui($browser);
            $this->lihat($browser);

            $browser->type('@filter-search', 'TC22-05');
            $this->tungguTitikDiperbarui($browser, 1);
            $this->lihat($browser);

            $browser->click('@btn-reset-filter');
            $this->tungguTitikDiperbarui($browser, $expectedTotal);
            $this->lihat($browser);

            $browser->assertSelected('@filter-kategori', '')
                ->assertSelected('@filter-status', '')
                ->assertSelected('@filter-kecamatan', '')
                ->assertInputValue('@filter-search', '');

            $this->assertSame($expectedTotal, $this->bacaJumlahTitik($browser));
            $this->assertSame($expectedTotal, $this->hitungMarker($browser));
        });
    }
}

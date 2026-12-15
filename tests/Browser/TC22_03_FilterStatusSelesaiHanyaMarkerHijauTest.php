<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_03_FilterStatusSelesaiHanyaMarkerHijauTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-03 / AC22-06, AC22-07: Pilih Status = Selesai -> hanya marker Selesai tampil dan jumlah titik berubah tanpa reload
    public function test_tc22_03_filter_status_selesai_hanya_marker_hijau(): void
    {
        $this->seedDasar('TC22-03');
        $expectedSelesai = min(500, LaporanKerusakan::where('status', 'selesai')->count());

        $this->browse(function (Browser $browser) use ($expectedSelesai) {
            $this->bukaPetaPublik($browser);
            $this->lihat($browser);

            $browser->select('@filter-status', 'selesai');
            $this->tungguTitikDiperbarui($browser, $expectedSelesai);
            $this->lihat($browser);

            $this->assertSame($expectedSelesai, $this->bacaJumlahTitik($browser));
            $this->assertSame($expectedSelesai, $this->hitungMarker($browser, 'selesai'));
            $this->assertSame(0, $this->hitungMarker($browser, 'menunggu_verifikasi'));
            $this->assertSame(0, $this->hitungMarker($browser, 'diproses'));
        });
    }
}

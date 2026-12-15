<?php

namespace Tests\Browser;

use App\Models\LaporanKerusakan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_01_GuestBukaPetaMarkerTampilSesuaiStatusTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-01 / AC22-02, AC22-03, AC22-04: Buka halaman peta sebagai tamu, marker tampil sesuai jumlah & status, teks "Menampilkan N titik" dan kartu ringkasan benar
    public function test_tc22_01_guest_buka_peta_marker_tampil_sesuai_status(): void
    {
        $this->seedDasar('TC22-01');

        $expectedTotal = min(500, LaporanKerusakan::count());
        $expectedMenunggu = LaporanKerusakan::where('status', 'menunggu_verifikasi')->count();
        $expectedDiproses = LaporanKerusakan::where('status', 'diproses')->count();
        $expectedSelesai = LaporanKerusakan::where('status', 'selesai')->count();

        $this->browse(function (Browser $browser) use ($expectedTotal, $expectedMenunggu, $expectedDiproses, $expectedSelesai) {
            $this->bukaPetaPublik($browser);
            $this->lihat($browser);

            $this->assertSame($expectedTotal, $this->bacaJumlahTitik($browser));
            $this->assertSame($expectedTotal, $this->hitungMarker($browser));
            $this->assertGreaterThanOrEqual(1, $this->hitungMarker($browser, 'menunggu_verifikasi'));
            $this->assertGreaterThanOrEqual(1, $this->hitungMarker($browser, 'diproses'));
            $this->assertGreaterThanOrEqual(1, $this->hitungMarker($browser, 'selesai'));

            $browser->assertSeeIn('@stat-total', (string) LaporanKerusakan::count())
                ->assertSeeIn('@stat-menunggu', (string) $expectedMenunggu)
                ->assertSeeIn('@stat-diproses', (string) $expectedDiproses)
                ->assertSeeIn('@stat-selesai', (string) $expectedSelesai);
        });
    }
}

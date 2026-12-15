<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_02_KlikMarkerMenampilkanPopupDetailTanpaDataPelaporTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-02 / AC22-05, AC22-11: Klik salah satu marker menampilkan popup (kode tiket, judul, kategori, status, alamat, tautan detail) tanpa data pribadi pelapor
    public function test_tc22_02_klik_marker_menampilkan_popup_detail_tanpa_data_pelapor(): void
    {
        $data = $this->seedDasar('TC22-02');

        $this->browse(function (Browser $browser) use ($data) {
            $this->bukaPetaPublik($browser);

            $browser->waitFor('#leafletPublicMap .custom-leaflet-marker', 10)
                ->click('#leafletPublicMap .custom-leaflet-marker')
                ->waitFor('.leaflet-popup-content', 5);
            $this->lihat($browser);

            $popupText = $browser->text('.leaflet-popup-content');
            $this->assertStringContainsString('INFRA-', $popupText);
            $this->assertStringContainsString('Kel.', $popupText);
            $this->assertStringContainsString('Lacak Tiket', $popupText);

            $this->assertStringNotContainsString($data['warga']->name, $popupText);
            $this->assertStringNotContainsString($data['warga']->email, $popupText);
            $this->assertStringNotContainsString((string) $data['warga']->phone, $popupText);
        });
    }
}

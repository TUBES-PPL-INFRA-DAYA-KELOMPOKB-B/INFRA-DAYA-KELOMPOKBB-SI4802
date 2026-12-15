<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_08_LaporanDitolakDanTanpaKoordinatTidakTampilTest extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-08 / AC22-10, AC22-11: Respons data peta tidak memuat nama, kontak, atau user_id/warga_id pelapor
    public function test_tc22_08_laporan_ditolak_dan_tanpa_koordinat_tidak_tampil(): void
    {
        $data = $this->seedDasar('TC22-08');

        $this->browse(function (Browser $browser) use ($data) {
            $this->bukaPetaPublik($browser);
            $this->lihat($browser);

            $apiUrl = route('api.peta.markers');
            $browser->visit($apiUrl);
            $this->lihat($browser);

            $body = (string) ($browser->script('return document.body ? document.body.innerText : "";')[0] ?? '');
            $json = json_decode($body, true);

            $this->assertIsArray($json);
            $this->assertTrue($json['success'] ?? false);

            foreach ($json['data'] ?? [] as $item) {
                $this->assertArrayNotHasKey('user_id', $item);
                $this->assertArrayNotHasKey('warga_id', $item);
                $this->assertArrayNotHasKey('nama_pelapor', $item);
                $this->assertArrayNotHasKey('kontak_pelapor', $item);
                $this->assertArrayNotHasKey('phone', $item);
                $this->assertArrayNotHasKey('email', $item);
            }

            $this->assertStringNotContainsString($data['warga']->name, $body);
            $this->assertStringNotContainsString($data['warga']->email, $body);
            $this->assertStringNotContainsString((string) $data['warga']->phone, $body);
        });
    }
}

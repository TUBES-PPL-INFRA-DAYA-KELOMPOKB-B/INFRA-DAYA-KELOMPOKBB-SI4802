<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PetaPublikHelpers;
use Tests\DuskTestCase;

class TC22_07_ParameterFilterTidakValidTidakError500Test extends DuskTestCase
{
    use PetaPublikHelpers;

    // TC22-07 / AC22-12: Visit endpoint data peta dengan parameter tidak valid -> bukan HTTP 500, tidak ada stack trace, data tidak bocor
    public function test_tc22_07_parameter_filter_tidak_valid_tidak_error_500(): void
    {
        $this->seedDasar('TC22-07');

        $this->browse(function (Browser $browser) {
            $url = route('api.peta.markers', [
                'status' => 'hack',
                'kecamatan_id' => 'abc',
                'q' => "' OR 1=1 --",
                'search' => "' OR 1=1 --",
            ]);

            $browser->logout()
                ->resize(1400, 1000)
                ->visit($url);
            $this->lihat($browser);

            $body = (string) ($browser->script('return document.body ? document.body.innerText : "";')[0] ?? '');
            $json = json_decode($body, true);

            $this->assertIsArray($json);
            $this->assertTrue($json['success'] ?? false);
            $this->assertStringNotContainsString('SQLSTATE', $body);
            $this->assertStringNotContainsString('Exception', $body);
            $this->assertStringNotContainsString('Stack trace', $body);
        });
    }
}

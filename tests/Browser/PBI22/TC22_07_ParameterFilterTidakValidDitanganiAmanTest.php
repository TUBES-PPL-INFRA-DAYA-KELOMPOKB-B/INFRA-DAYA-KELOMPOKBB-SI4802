<?php

namespace Tests\Browser\PBI22;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC22_07_ParameterFilterTidakValidDitanganiAmanTest extends DuskTestCase
{
    // TC22-07 / AC22-12: Parameter filter tidak valid ke endpoint API peta diabaikan dengan aman tanpa galat 500 dan tanpa kebocoran data
    public function test_tc22_07_parameter_filter_tidak_valid_ditangani_aman(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->showHud('Step 1: Membuka halaman peta publik (/peta-publik)');
            $browser->visit(route('peta.publik'))
                ->waitFor('#leafletPublicMap', 10)
                ->waitUntilMissing('#loading_indicator:not(.hidden)', 10);

            $browser->showHud('Step 2: Mengirim request API peta dengan parameter tidak valid (status=hack, kecamatan_id=abc, SQL injection)');
            $browser->pause(300);

            $result = $browser->script(<<<'JS'
                const url = '/api/peta-publik/markers?status=hack&kecamatan_id=abc&search=' + encodeURIComponent("' OR 1=1 --");
                const xhr = new XMLHttpRequest();
                xhr.open('GET', url, false);
                xhr.send(null);
                return { status: xhr.status, body: xhr.responseText };
            JS);

            $httpStatus = $result[0]['status'] ?? 0;
            $rawBody = $result[0]['body'] ?? '';
            $json = json_decode($rawBody, true);

            $browser->showHud("Step 3: Memverifikasi respons aman (HTTP {$httpStatus}), tidak ada error 500, dan tidak ada kebocoran data");
            $browser->pause(500);

            $this->assertNotEquals(500, $httpStatus, 'Endpoint tidak boleh mengembalikan HTTP 500.');
            $this->assertContains($httpStatus, [200, 422]);
            $this->assertIsArray($json);
            $this->assertTrue($json['success'] ?? false);
            $this->assertStringNotContainsString('SQLSTATE', $rawBody);
            $this->assertStringNotContainsString('password', $rawBody);
            $this->assertStringNotContainsString('warga_id', $rawBody);
        });
    }
}

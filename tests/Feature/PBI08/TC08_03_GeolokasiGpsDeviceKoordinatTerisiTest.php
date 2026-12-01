<?php

namespace Tests\Feature\PBI08;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC08-03 [Normal]
 * Prasyarat: W1 berada di perangkat dengan GPS aktif
 * Langkah Pengujian: Klik tombol "Gunakan GPS Saya", izinkan akses browser (allow)
 * Input Data: Event geolokasi browser allow
 * Expected Output: Marker berpindah ke lokasi fisik perangkat pengguna dan koordinat terisi
 */
class TC08_03_GeolokasiGpsDeviceKoordinatTerisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_03_elemen_gps_dan_fungsi_geolokasi_aktif(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.create'));

        $response->assertOk();
        $response->assertSee('id="btnUseMyLocation"', false);
        $response->assertSee('getCurrentLocation', false);
        $response->assertSee('navigator.geolocation', false);
    }
}


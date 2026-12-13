<?php

namespace Tests\Feature\PBI08;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC08-05 [Exception]
 * Prasyarat: W1 membuka form lapor
 * Langkah Pengujian: Klik "Gunakan GPS Saya", lalu tolak (block) izin browser
 * Input Data: Event geolokasi browser denied (PERMISSION_DENIED)
 * Expected Output: Muncul notifikasi "Izin lokasi tidak diberikan"; peta tetap aktif untuk digeser manual
 */
class TC08_05_IzinLokasiDitolakPetaTetapAktifTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_05_handler_penolakan_izin_geolokasi_tersedia(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.create'));

        $response->assertOk();
        $response->assertSee('PERMISSION_DENIED', false);
        $response->assertSee('Izin lokasi tidak diberikan', false);
    }
}


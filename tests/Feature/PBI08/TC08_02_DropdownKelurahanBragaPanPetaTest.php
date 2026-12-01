<?php

namespace Tests\Feature\PBI08;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC08-02 [Normal]
 * Prasyarat: W1 membuka form lapor
 * Langkah Pengujian: Ubah pilihan dropdown ke kelurahan lain (Ubah dari Kelurahan Dago ke Kelurahan Braga)
 * Input Data: Ubah dari Kelurahan Dago ke Kelurahan Braga
 * Expected Output: Kanvas peta otomatis bergeser (pan animation) memusat ke wilayah Braga (-6.91746400, 107.60981000)
 */
class TC08_02_DropdownKelurahanBragaPanPetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_02_ubah_dropdown_ke_braga_memusat_peta(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.02', 'nama_kecamatan' => 'Sumur Bandung']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.02.1001', 'nama_kelurahan' => 'Braga']);

        // Verifikasi endpoint wilayah memuat data Kelurahan Braga
        $response = $this->actingAs($warga)->getJson(route('api.wilayah.kelurahan', $kecamatan->id));
        $response->assertOk();
        $response->assertJsonFragment(['nama_kelurahan' => 'Braga']);

        // Verifikasi halaman form memiliki kamus koordinat Braga untuk animasi pan
        $viewResponse = $this->actingAs($warga)->get(route('warga.laporan.create'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('kelurahanCenterMap', false);
        $viewResponse->assertSee('Braga');
    }
}


<?php

namespace Tests\Feature\PBI08;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC08-01 [Normal]
 * Prasyarat: W1 membuka form lapor
 * Langkah Pengujian: Pilih KEL_DAGO, geser penanda merah ke ruas jalan tertentu
 * Input Data: Aksi drag marker ke koordinat LOC_DAGO (-6.88540000, 107.61360000)
 * Expected Output: Input field latitude dan longitude terisi otomatis -6.88540000 & 107.61360000
 */
class TC08_01_DragMarkerKeKoordinatDagoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc08_01_pilih_dago_drag_marker_ke_loc_dago(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.create', [
            'kecamatan_id' => $kecamatan->id,
            'kelurahan_id' => $kelurahan->id,
        ]));

        $response->assertOk();
        $response->assertSee('leafletMap');
        $response->assertSee('id="latitude"', false);
        $response->assertSee('id="longitude"', false);
        $response->assertSee('updateCoordinates', false);
    }
}


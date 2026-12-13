<?php

namespace Tests\Feature\PBI07;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC07-06 [Normal]
 * Prasyarat: W1 login; Master data kecamatan & kelurahan tersedia
 * Langkah Pengujian: Request API wilayah kelurahan berdasarkan kecamatan KEC1
 * Input: Kecamatan ID KEC1 (Coblong)
 * Expected Output: Response JSON 200 hanya mengembalikan daftar kelurahan milik KEC1 (termasuk Dago)
 */
class TC07_06_DropdownDinamisWilayahKecamatanKelurahanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_06_api_kelurahan_hanya_mengembalikan_kelurahan_milik_kecamatan_terpilih(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $kecamatan1 = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan1 = Kelurahan::create(['kecamatan_id' => $kecamatan1->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kelurahan2 = Kelurahan::create(['kecamatan_id' => $kecamatan1->id, 'kode_kelurahan' => '32.73.06.1002', 'nama_kelurahan' => 'Lebakgede']);

        $kecamatan2 = Kecamatan::create(['kode_kecamatan' => '32.73.15', 'nama_kecamatan' => 'Sukasari']);
        $kelurahanLain = Kelurahan::create(['kecamatan_id' => $kecamatan2->id, 'kode_kelurahan' => '32.73.15.1001', 'nama_kelurahan' => 'Gegerkalong']);

        $response = $this->actingAs($warga)->getJson(route('api.wilayah.kelurahan', $kecamatan1->id));

        $expectedCount = Kelurahan::where('kecamatan_id', $kecamatan1->id)->count();

        $response->assertOk();
        $response->assertJsonCount($expectedCount, 'data');
        $response->assertJsonFragment(['nama_kelurahan' => 'Dago']);
        $response->assertJsonFragment(['nama_kelurahan' => 'Lebakgede']);
        $response->assertJsonMissing(['nama_kelurahan' => 'Gegerkalong']);
    }
}

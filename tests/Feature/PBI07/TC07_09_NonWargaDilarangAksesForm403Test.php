<?php

namespace Tests\Feature\PBI07;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC07-09 [Exception]
 * Prasyarat: ADM1 login (role 'admin')
 * Langkah Pengujian: Pengguna dengan role non-warga mencoba mengakses form laporan warga
 * Input: Sesi pengguna role 'admin'
 * Expected Output: Akses ditolak dengan status HTTP 403 Forbidden
 */
class TC07_09_NonWargaDilarangAksesForm403Test extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_09_non_warga_dilarang_mengakses_form_laporan_403(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('warga.laporan.create'));

        $response->assertForbidden();
    }
}


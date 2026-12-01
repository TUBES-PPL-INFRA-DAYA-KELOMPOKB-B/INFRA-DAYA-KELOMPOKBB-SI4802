<?php

namespace Tests\Feature\PBI05;

use App\Models\User;
use Tests\Feature\UserRoleManagementTest;

/**
 * Backend Feature Test untuk Modul PBI-05 (Pengaturan Role & Hak Akses Pengguna - RBAC)
 * Menjalankan seluruh test case resmi PBI-05.
 */
class PBI05_AturRoleAksesTest extends UserRoleManagementTest
{
    public function test_tc02_03_role_kosong_dan_rx_ditolak_422(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $target = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        foreach ([[], ['role' => 'RX']] as $payload) {
            $this->actingAs($admin)
                ->patchJson(route('admin.users.update-role', $target->id), $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('role');

            $this->assertSame('warga', $target->fresh()->role);
        }
    }
}

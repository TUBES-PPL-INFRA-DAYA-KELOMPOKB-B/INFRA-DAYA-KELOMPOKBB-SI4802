<?php

namespace Tests\Feature\PBI28;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC28_06_EmptyStateBelumAdaPemberitahuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc28_06_empty_state_saat_belum_memiliki_notifikasi(): void
    {
        $warga = User::factory()->create(['email' => 'warga1@bandung.test', 'role' => 'warga']);

        $this->actingAs($warga)
            ->get(route('warga.laporan.saya'))
            ->assertStatus(200)
            ->assertSee('Belum ada pemberitahuan')
            ->assertDontSee('dusk="notif-badge"', false);

        $this->actingAs($warga)
            ->get(route('warga.notifikasi.index'))
            ->assertStatus(200)
            ->assertSee('Belum ada notifikasi')
            ->assertSee('0')
            ->assertSee('belum dibaca');
    }
}


<?php

namespace Tests\Feature\PBI28;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC28_08_GuestTanpaLoginDialihkanKeLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc28_08_guest_tanpa_login_dialihkan_ke_halaman_login(): void
    {
        $this->get(route('warga.notifikasi.index'))
            ->assertStatus(302)
            ->assertRedirect(route('login'));

        $this->post(route('warga.notifikasi.read-all'))
            ->assertStatus(302)
            ->assertRedirect(route('login'));
    }
}


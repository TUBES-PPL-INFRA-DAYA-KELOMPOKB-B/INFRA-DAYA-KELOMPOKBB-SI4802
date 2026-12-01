<?php

namespace Tests\Feature\PBI07;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC07-08 [Exception]
 * Prasyarat: GUEST (pengguna anonim tanpa sesi login aktif)
 * Langkah Pengujian: Mengakses endpoint /warga/lapor tanpa sesi terotentikasi
 * Input: Request GET tanpa sesi login
 * Expected Output: Sistem mengalihkan pengguna (302 Redirect) ke halaman /login
 */
class TC07_08_AksesFormTanpaLoginDialihkanKeLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_08_pengguna_tanpa_login_dialihkan_ke_halaman_login(): void
    {
        $response = $this->get(route('warga.laporan.create'));

        $response->assertRedirect(route('login'));
    }
}


<?php

namespace Tests\Feature\PBI23;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC_ANON_03_ValidasiGagalSaatKolomWajibKosongTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-ANON-03 (Exception):
     * GUEST1 menekan tombol "Kirim Laporan" tanpa mengisi deskripsi, lokasi, dan foto bukti.
     */
    public function test_tc_anon_03_validasi_gagal_saat_kolom_wajib_kosong(): void
    {
        $response = $this->from(route('warga.laporan.create'))
            ->post(route('warga.laporan.store'), [
                'kategori_id' => 1,
                'judul' => 'Jalan berlubang parah',
                'deskripsi' => '',
                'deskripsi_kondisi' => '',
                'alamat_lokasi' => '',
                'patokan_lokasi' => '',
                'kelurahan_id' => '',
                'latitude' => '',
                'longitude' => '',
                'foto' => null,
                'foto_bukti_sebelum' => null,
                'g-recaptcha-response' => 'CAPTCHA_VALID',
            ]);

        $response->assertRedirect(route('warga.laporan.create'));
        $response->assertSessionHasErrors([
            'deskripsi_kondisi',
            'kelurahan_id',
            'latitude',
            'longitude',
            'foto_bukti_sebelum',
        ]);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}

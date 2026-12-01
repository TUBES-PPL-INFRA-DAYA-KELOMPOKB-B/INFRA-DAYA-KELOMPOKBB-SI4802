<?php

namespace Tests\Feature\PBI07;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC07-03 [Exception]
 * Prasyarat: W1 login
 * Langkah Pengujian: Isi form lengkap tetapi tidak memilih berkas foto, submit
 * Input: Field form valid, Foto: NULL
 * Expected Output: Validasi gagal; pesan "Foto bukti kerusakan wajib diunggah" muncul; record batal tersimpan
 */
class TC07_03_ValidasiFotoWajibDiunggahTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc07_03_laporan_tanpa_foto_bukti_ditolak_validasi(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::create(['kode_kecamatan' => '32.73.06', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create(['kecamatan_id' => $kecamatan->id, 'kode_kelurahan' => '32.73.06.1001', 'nama_kelurahan' => 'Dago']);
        $kategori = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'deskripsi' => 'Kerusakan jalan', 'bobot_prioritas' => 3]);

        $response = $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan Rusak di Dago',
            'deskripsi_kondisi' => 'Kondisi aspal rusak parah.',
            'kategori_id' => $kategori->id,
            'kelurahan_id' => $kelurahan->id,
            'latitude' => -6.89123456,
            'longitude' => 107.61234567,
            'foto_bukti_sebelum' => null,
        ]);

        $response->assertSessionHasErrors(['foto_bukti_sebelum']);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }
}


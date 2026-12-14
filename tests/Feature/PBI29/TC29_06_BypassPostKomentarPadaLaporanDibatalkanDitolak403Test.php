<?php

namespace Tests\Feature\PBI29;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC29_06_BypassPostKomentarPadaLaporanDibatalkanDitolak403Test extends TestCase
{
    use RefreshDatabase;

    public function test_tc29_06_bypass_post_komentar_pada_laporan_dibatalkan_ditolak_403(): void
    {
        $w1 = User::factory()->create(['role' => 'warga']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $lapBatal = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-CONTOH-002',
            'warga_id' => $w1->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Laporan Dibatalkan Warga',
            'deskripsi_kondisi' => 'Sudah diperbaiki swadaya.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Sudah diperbaiki warga.',
            'prioritas' => 'rendah',
        ]);

        $this->actingAs($w1)
            ->post(route('laporan.komentar.store', $lapBatal->id), [
                'isi_komentar' => 'Tes komentar',
            ])
            ->assertStatus(403);

        $this->assertDatabaseCount('komentar_laporan', 0);
    }
}


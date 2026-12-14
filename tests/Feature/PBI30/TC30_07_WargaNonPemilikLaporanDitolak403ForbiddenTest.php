<?php

namespace Tests\Feature\PBI30;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC30_07_WargaNonPemilikLaporanDitolak403ForbiddenTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc30_07_warga_bukan_pemilik_ditolak_403_saat_kirim_penilaian(): void
    {
        $w1 = User::factory()->create(['role' => 'warga']);
        $w2 = User::factory()->create(['role' => 'warga']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $lapSelesai = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-501',
            'warga_id' => $w1->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Perbaikan Jalan Simpang Dago',
            'deskripsi_kondisi' => 'Aspal berlubang telah ditambal.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sebelum.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/sesudah.jpg',
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'selesai_at' => now(),
        ]);

        $this->actingAs($w2)
            ->get(route('warga.laporan.penilaian', $lapSelesai->id))
            ->assertStatus(403);

        $this->actingAs($w2)
            ->post(route('warga.laporan.penilaian.store', $lapSelesai->id), [
                'rating' => 1,
                'ulasan' => 'Spam',
            ])
            ->assertStatus(403);

        $this->assertDatabaseCount('umpan_balik', 0);
    }
}


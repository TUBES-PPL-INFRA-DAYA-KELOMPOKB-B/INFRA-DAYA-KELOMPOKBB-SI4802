<?php

namespace Tests\Feature\PBI30;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC30_06_LaporanBelumSelesaiDitolak403ForbiddenTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc30_06_laporan_berstatus_diproses_tidak_menampilkan_form_dan_ditolak_403(): void
    {
        $w1 = User::factory()->create(['role' => 'warga']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $lapProses = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-502',
            'warga_id' => $w1->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Perbaikan Jalan Masih Diproses',
            'deskripsi_kondisi' => 'Sedang dalam pengerjaan.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sebelum.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        // Halaman detail laporan tidak menampilkan tombol Beri penilaian
        $this->actingAs($w1)
            ->get(route('warga.laporan.show', $lapProses->id))
            ->assertStatus(200)
            ->assertDontSee('Beri penilaian');

        // Akses form penilaian dan POST ditolak 403 Forbidden
        $this->actingAs($w1)
            ->get(route('warga.laporan.penilaian', $lapProses->id))
            ->assertStatus(403);

        $this->actingAs($w1)
            ->post(route('warga.laporan.penilaian.store', $lapProses->id), [
                'rating' => 5,
                'ulasan' => 'Tes',
            ])
            ->assertStatus(403);

        $this->assertDatabaseCount('umpan_balik', 0);
    }
}


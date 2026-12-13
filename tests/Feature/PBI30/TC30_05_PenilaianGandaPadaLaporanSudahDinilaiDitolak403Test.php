<?php

namespace Tests\Feature\PBI30;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC30_05_PenilaianGandaPadaLaporanSudahDinilaiDitolak403Test extends TestCase
{
    use RefreshDatabase;

    public function test_tc30_05_penilaian_ganda_pada_laporan_sudah_dinilai_ditolak_403(): void
    {
        $w1 = User::factory()->create(['role' => 'warga']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $lapDinilai = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-503',
            'warga_id' => $w1->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Perbaikan Jalan Sudah Dinilai',
            'deskripsi_kondisi' => 'Aspal berlubang telah ditambal.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sebelum.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/sesudah.jpg',
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'selesai_at' => now(),
        ]);

        UmpanBalik::create([
            'laporan_id' => $lapDinilai->id,
            'warga_id' => $w1->id,
            'rating' => 5,
            'ulasan' => 'Ulasan pertama yang sudah tersimpan.',
        ]);

        // Form tidak aktif di UI (mode baca)
        $this->actingAs($w1)
            ->get(route('warga.laporan.penilaian', $lapDinilai->id))
            ->assertStatus(200)
            ->assertSee('Penilaian telah dikirim (Mode Baca)')
            ->assertDontSee('Kirim penilaian');

        // Request POST kedua ditolak 403 Forbidden
        $this->actingAs($w1)
            ->post(route('warga.laporan.penilaian.store', $lapDinilai->id), [
                'rating' => 4,
                'ulasan' => 'Ulasan kedua',
            ])
            ->assertStatus(403);

        $this->assertDatabaseCount('umpan_balik', 1);
    }
}


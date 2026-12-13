<?php

namespace Tests\Feature\PBI29;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\KomentarLaporan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC29_05_LaporanDibatalkanMenutupFormDanMenampilkanRiwayatTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc29_05_laporan_dibatalkan_menutup_form_komentar_namun_riwayat_tetap_terbaca(): void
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

        KomentarLaporan::create([
            'laporan_id' => $lapBatal->id,
            'user_id' => $w1->id,
            'isi_komentar' => 'Riwayat komentar sebelum tiket dibatalkan.',
        ]);

        $response = $this->actingAs($w1)->get(route('warga.laporan.show', $lapBatal->id));
        $response->assertStatus(200)
            ->assertSee('Riwayat komentar sebelum tiket dibatalkan.')
            ->assertSee('Kolom komentar telah ditutup')
            ->assertDontSee('Kirim komentar');
    }
}


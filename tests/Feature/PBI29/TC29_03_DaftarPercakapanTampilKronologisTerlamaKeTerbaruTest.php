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

class TC29_03_DaftarPercakapanTampilKronologisTerlamaKeTerbaruTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc29_03_daftar_percakapan_tampil_kronologis_terlama_hingga_terbaru(): void
    {
        $w1 = User::factory()->create(['role' => 'warga', 'name' => 'Budi Warga']);
        $adm1 = User::factory()->create(['role' => 'admin', 'name' => 'Siti Admin']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $lapAktif = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-CONTOH-001',
            'warga_id' => $w1->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Jalan Berlubang Dekat Simpang Dago',
            'deskripsi_kondisi' => 'Kondisi jalan ambles selebar 1 meter.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        $k1 = KomentarLaporan::create([
            'laporan_id' => $lapAktif->id,
            'user_id' => $w1->id,
            'isi_komentar' => 'Komentar Pertama (Terlama)',
        ]);
        $k1->forceFill(['created_at' => now()->subMinutes(30), 'updated_at' => now()->subMinutes(30)])->saveQuietly();

        $k2 = KomentarLaporan::create([
            'laporan_id' => $lapAktif->id,
            'user_id' => $adm1->id,
            'isi_komentar' => 'Komentar Kedua (Tengah)',
        ]);
        $k2->forceFill(['created_at' => now()->subMinutes(20), 'updated_at' => now()->subMinutes(20)])->saveQuietly();

        $k3 = KomentarLaporan::create([
            'laporan_id' => $lapAktif->id,
            'user_id' => $w1->id,
            'isi_komentar' => 'Komentar Ketiga (Terbaru)',
        ]);
        $k3->forceFill(['created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10)])->saveQuietly();

        $response = $this->actingAs($w1)->get(route('warga.laporan.show', $lapAktif->id));
        $response->assertStatus(200)
            ->assertSeeInOrder([
                'Komentar Pertama (Terlama)',
                'Komentar Kedua (Tengah)',
                'Komentar Ketiga (Terbaru)',
            ]);
    }
}


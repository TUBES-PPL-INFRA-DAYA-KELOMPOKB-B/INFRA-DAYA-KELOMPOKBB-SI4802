<?php

namespace Tests\Feature\PBI29;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC29_01_WargaKirimKomentarTersimpanDenganLabelWargaPelaporTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc29_01_warga_kirim_komentar_tersimpan_dengan_label_warga_pelapor(): void
    {
        $w1 = User::factory()->create(['role' => 'warga', 'name' => 'Budi Warga']);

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

        $isiKomentar = 'Titik berada dekat persimpangan, sisi kiri jalan.';

        $this->actingAs($w1)
            ->post(route('laporan.komentar.store', $lapAktif->id), [
                'isi_komentar' => $isiKomentar,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('komentar_laporan', [
            'laporan_id' => $lapAktif->id,
            'user_id' => $w1->id,
            'isi_komentar' => $isiKomentar,
        ]);

        $this->actingAs($w1)
            ->get(route('warga.laporan.show', $lapAktif->id))
            ->assertStatus(200)
            ->assertSee($isiKomentar)
            ->assertSee('Warga Pelapor');
    }
}


<?php

namespace Tests\Feature\PBI29;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC29_02_AdminDanPetugasKirimKomentarTampilDenganLabelPeranTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc29_02_admin_dan_petugas_kirim_komentar_tampil_berurutan_dengan_label_peran(): void
    {
        $w1 = User::factory()->create(['role' => 'warga', 'name' => 'Budi Warga']);
        $adm1 = User::factory()->create(['role' => 'admin', 'name' => 'Siti Admin']);
        $pet1 = User::factory()->create(['role' => 'petugas', 'name' => 'Andi Petugas']);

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

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/2026/101',
            'laporan_id' => $lapAktif->id,
            'admin_id' => $adm1->id,
            'petugas_id' => $pet1->id,
            'catatan_instruksi' => 'Segera periksa dan perbaiki lokasi kerusakan.',
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(2),
            'status_penugasan' => 'ditugaskan',
        ]);

        $pesanAdmin = 'Sudah kami disposisikan ke tim lapangan untuk pengecekan.';
        $pesanPetugas = 'Tim sedang menuju lokasi dengan material aspal.';

        $this->actingAs($adm1)
            ->post(route('laporan.komentar.store', $lapAktif->id), [
                'isi_komentar' => $pesanAdmin,
            ])
            ->assertRedirect();

        $this->actingAs($pet1)
            ->post(route('laporan.komentar.store', $lapAktif->id), [
                'isi_komentar' => $pesanPetugas,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('komentar_laporan', 2);

        $response = $this->actingAs($w1)->get(route('warga.laporan.show', $lapAktif->id));
        $response->assertStatus(200)
            ->assertSee('Admin DSDABM')
            ->assertSee($pesanAdmin)
            ->assertSee('Petugas Lapangan')
            ->assertSee($pesanPetugas);
    }
}


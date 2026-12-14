<?php

namespace Tests\Feature\PBI30;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC30_02_KirimRating5DanUlasanTersimpanSertaFormTerkunciTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc30_02_kirim_rating_5_dan_ulasan_tersimpan_serta_form_terkunci(): void
    {
        $w1 = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);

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

        $disposisi = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/2026/501',
            'laporan_id' => $lapSelesai->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'catatan_instruksi' => 'Perbaiki segera.',
            'tanggal_disposisi' => now()->subDays(2),
            'tenggat_waktu' => now()->addDays(1),
            'status_penugasan' => 'selesai',
        ]);

        HasilPerbaikan::create([
            'disposisi_id' => $disposisi->id,
            'petugas_id' => $petugas->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/hasil_resmi.jpg',
            'catatan_perbaikan' => 'Aspal hotmix telah diratakan sempurna.',
            'tanggal_selesai' => now(),
        ]);

        $ulasan = 'Jalan sudah mulus dan rapi kembali.';

        $this->actingAs($w1)
            ->post(route('warga.laporan.penilaian.store', $lapSelesai->id), [
                'rating' => 5,
                'ulasan' => $ulasan,
            ])
            ->assertRedirect(route('warga.laporan.penilaian', $lapSelesai->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('umpan_balik', [
            'laporan_id' => $lapSelesai->id,
            'warga_id' => $w1->id,
            'rating' => 5,
            'ulasan' => $ulasan,
        ]);

        $this->actingAs($w1)
            ->get(route('warga.laporan.penilaian', $lapSelesai->id))
            ->assertStatus(200)
            ->assertSee('Penilaian telah dikirim (Mode Baca)')
            ->assertSee('5 dari 5 Bintang')
            ->assertSee($ulasan)
            ->assertDontSee('Kirim penilaian');
    }
}


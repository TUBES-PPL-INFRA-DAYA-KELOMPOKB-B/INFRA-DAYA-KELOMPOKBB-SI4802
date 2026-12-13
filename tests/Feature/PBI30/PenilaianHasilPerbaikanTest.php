<?php

namespace Tests\Feature\PBI30;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianHasilPerbaikanTest extends TestCase
{
    use RefreshDatabase;

    protected function createLaporanDenganHasil(User $warga, string $status = 'selesai'): LaporanKerusakan
    {
        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Perbaikan Jalan Simpang Dago',
            'deskripsi_kondisi' => 'Aspal berlubang telah ditambal.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sebelum.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/sesudah.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
            'selesai_at' => $status === 'selesai' ? now() : null,
        ]);

        $disposisi = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/2026/'.rand(100, 999),
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'catatan_instruksi' => 'Perbaiki segera.',
            'tanggal_disposisi' => now()->subDays(2),
            'tenggat_waktu' => now()->addDays(1),
            'status_penugasan' => $status === 'selesai' ? 'selesai' : 'ditugaskan',
        ]);

        if ($status === 'selesai') {
            HasilPerbaikan::create([
                'disposisi_id' => $disposisi->id,
                'petugas_id' => $petugas->id,
                'foto_bukti_sesudah' => 'laporan/sesudah/hasil_resmi.jpg',
                'catatan_perbaikan' => 'Aspal hotmix telah diratakan sempurna.',
                'tanggal_selesai' => now(),
            ]);
        }

        return $laporan;
    }

    public function test_warga_pemilik_dapat_melihat_halaman_penilaian_dan_bukti_penyelesaian(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporanDenganHasil($warga, 'selesai');

        $response = $this->actingAs($warga)->get(route('warga.laporan.penilaian', $laporan->id));

        $response->assertStatus(200)
            ->assertSee('Penilaian hasil perbaikan')
            ->assertSee('Nilai hasil penanganan')
            ->assertSee('Bukti penyelesaian')
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Jalan Raya / Trotoar')
            ->assertSee('laporan/sesudah/hasil_resmi.jpg')
            ->assertSee('Kirim penilaian');
    }

    public function test_warga_dapat_mengirim_rating_dan_ulasan_serta_terkunci_readonly(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporanDenganHasil($warga, 'selesai');

        $response = $this->actingAs($warga)->post(route('warga.laporan.penilaian.store', $laporan->id), [
            'rating' => 5,
            'ulasan' => 'Aspal sudah mulus dan pengerjaan sangat cepat.',
        ]);

        $response->assertRedirect(route('warga.laporan.penilaian', $laporan->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('umpan_balik', [
            'laporan_id' => $laporan->id,
            'warga_id' => $warga->id,
            'rating' => 5,
            'ulasan' => 'Aspal sudah mulus dan pengerjaan sangat cepat.',
        ]);

        // Cek halaman beralih ke mode baca (read-only)
        $this->actingAs($warga)
            ->get(route('warga.laporan.penilaian', $laporan->id))
            ->assertStatus(200)
            ->assertSee('Penilaian telah dikirim (Mode Baca)')
            ->assertSee('5 dari 5 Bintang')
            ->assertSee('Aspal sudah mulus dan pengerjaan sangat cepat.')
            ->assertDontSee('Kirim penilaian');

        // Upaya pengiriman ulang (POST kedua) wajib ditolak 403 Forbidden
        $this->actingAs($warga)
            ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                'rating' => 1,
                'ulasan' => 'Coba ubah nilai.',
            ])
            ->assertStatus(403);

        $this->assertDatabaseCount('umpan_balik', 1);
    }

    public function test_validasi_rating_kosong_dan_di_luar_rentang_1_sampai_5_ditolak(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporanDenganHasil($warga, 'selesai');

        // Rating kosong
        $this->actingAs($warga)
            ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                'ulasan' => 'Bagus.',
            ])
            ->assertSessionHasErrors('rating');

        // Rating = 0
        $this->actingAs($warga)
            ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                'rating' => 0,
                'ulasan' => 'Bagus.',
            ])
            ->assertSessionHasErrors('rating');

        // Rating = 6
        $this->actingAs($warga)
            ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                'rating' => 6,
                'ulasan' => 'Bagus.',
            ])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('umpan_balik', 0);
    }

    public function test_sanitasi_xss_dan_html_injection_pada_ulasan(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporanDenganHasil($warga, 'selesai');

        $this->actingAs($warga)
            ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                'rating' => 4,
                'ulasan' => "<script>alert('xss')</script><b>Pekerjaan</b> cukup baik dan rapi.",
            ])
            ->assertRedirect();

        $umpanBalik = UmpanBalik::firstOrFail();
        $this->assertEquals('Pekerjaan cukup baik dan rapi.', $umpanBalik->ulasan);
        $this->assertStringNotContainsString('<script>', $umpanBalik->ulasan);
    }

    public function test_tiket_belum_selesai_ditolak_403_forbidden(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        foreach (['menunggu_verifikasi', 'diproses', 'ditolak', 'dibatalkan'] as $status) {
            $laporan = $this->createLaporanDenganHasil($warga, $status);

            $this->actingAs($warga)
                ->get(route('warga.laporan.penilaian', $laporan->id))
                ->assertStatus(403);

            $this->actingAs($warga)
                ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                    'rating' => 5,
                    'ulasan' => 'Tidak boleh lolos.',
                ])
                ->assertStatus(403);
        }

        $this->assertDatabaseCount('umpan_balik', 0);
    }

    public function test_warga_non_pemilik_dan_role_lain_ditolak_403_forbidden(): void
    {
        $wargaPemilik = User::factory()->create(['role' => 'warga']);
        $wargaLain = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $laporan = $this->createLaporanDenganHasil($wargaPemilik, 'selesai');

        // Warga lain ditolak 403
        $this->actingAs($wargaLain)
            ->get(route('warga.laporan.penilaian', $laporan->id))
            ->assertStatus(403);
        $this->actingAs($wargaLain)
            ->post(route('warga.laporan.penilaian.store', $laporan->id), [
                'rating' => 2,
                'ulasan' => 'Bukan milik saya.',
            ])
            ->assertStatus(403);

        // Role admin ditolak 403
        $this->actingAs($admin)
            ->get(route('warga.laporan.penilaian', $laporan->id))
            ->assertStatus(403);
    }
}


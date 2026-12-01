<?php

namespace Tests\Feature\PBI29;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\KomentarLaporan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KomentarLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function createLaporan(User $warga, string $status = 'diproses'): LaporanKerusakan
    {
        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Aspal Ambles Dekat Dago',
            'deskripsi_kondisi' => 'Kondisi jalan ambles selebar 1 meter.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
        ]);
    }

    public function test_warga_admin_dan_petugas_ditugaskan_dapat_mengirim_dan_melihat_komentar(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'name' => 'Budi Warga']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Siti Admin']);
        $petugas = User::factory()->create(['role' => 'petugas', 'name' => 'Andi Petugas']);

        $laporan = $this->createLaporan($warga, 'diproses');
        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/2026/101',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'catatan_instruksi' => 'Segera periksa dan perbaiki lokasi kerusakan.',
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(2),
            'status_penugasan' => 'ditugaskan',
        ]);

        // 1. Warga Pelapor mengirim komentar
        $this->actingAs($warga)
            ->post(route('laporan.komentar.store', $laporan->id), [
                'isi_komentar' => 'Mohon segera ditangani karena rawan kecelakaan.',
            ])
            ->assertRedirect();

        // 2. Admin DSDABM mengirim komentar
        $this->actingAs($admin)
            ->post(route('laporan.komentar.store', $laporan->id), [
                'isi_komentar' => 'Sudah kami disposisikan ke tim lapangan.',
            ])
            ->assertRedirect();

        // 3. Petugas Lapangan ditugaskan mengirim komentar
        $this->actingAs($petugas)
            ->post(route('laporan.komentar.store', $laporan->id), [
                'isi_komentar' => 'Tim sedang menuju lokasi dengan material aspal.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('komentar_laporan', 3);

        // Verifikasi tampilan halaman diskusi memuat seluruh label peran & ketentuan
        $response = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));
        $response->assertStatus(200)
            ->assertSee('Percakapan laporan')
            ->assertSee('Ketentuan diskusi')
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Tulis komentar')
            ->assertSee('Tambahkan informasi yang relevan...')
            ->assertSee('Kirim komentar')
            ->assertSee('Warga Pelapor')
            ->assertSee('Admin DSDABM')
            ->assertSee('Petugas Lapangan');
    }

    public function test_validasi_komentar_kosong_ditolak(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'menunggu_verifikasi');

        $this->actingAs($warga)
            ->post(route('laporan.komentar.store', $laporan->id), [
                'isi_komentar' => '   ',
            ])
            ->assertSessionHasErrors('isi_komentar');

        $this->assertDatabaseCount('komentar_laporan', 0);
    }

    public function test_sanitasi_xss_dan_html_injection_pada_komentar(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'diproses');

        $this->actingAs($warga)
            ->post(route('laporan.komentar.store', $laporan->id), [
                'isi_komentar' => "<script>alert('xss')</script><b>Informasi</b> lokasi tepat di depan pos.",
            ])
            ->assertRedirect();

        $komentar = KomentarLaporan::firstOrFail();
        $this->assertEquals('Informasi lokasi tepat di depan pos.', $komentar->isi_komentar);
        $this->assertStringNotContainsString('<script>', $komentar->isi_komentar);
    }

    public function test_pengguna_tidak_terlibat_ditolak_403_forbidden(): void
    {
        $wargaPemilik = User::factory()->create(['role' => 'warga']);
        $wargaLain = User::factory()->create(['role' => 'warga']);
        $petugasDitugaskan = User::factory()->create(['role' => 'petugas']);
        $petugasLain = User::factory()->create(['role' => 'petugas']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $admin = User::factory()->create(['role' => 'admin']);

        $laporan = $this->createLaporan($wargaPemilik, 'diproses');
        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/2026/102',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugasDitugaskan->id,
            'catatan_instruksi' => 'Segera periksa lokasi.',
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(2),
            'status_penugasan' => 'ditugaskan',
        ]);

        // Warga lain ditolak (403)
        $this->actingAs($wargaLain)
            ->get(route('laporan.komentar.show', $laporan->id))
            ->assertStatus(403);
        $this->actingAs($wargaLain)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Coba masuk'])
            ->assertStatus(403);

        // Petugas yang tidak ditugaskan ditolak (403)
        $this->actingAs($petugasLain)
            ->get(route('laporan.komentar.show', $laporan->id))
            ->assertStatus(403);
        $this->actingAs($petugasLain)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Coba masuk'])
            ->assertStatus(403);

        // Pimpinan ditolak (403)
        $this->actingAs($pimpinan)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Coba masuk'])
            ->assertStatus(403);
    }

    public function test_laporan_dibatalkan_menutup_formulir_menolak_post_403_dan_tetap_menampilkan_riwayat(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $laporan = $this->createLaporan($warga, 'menunggu_verifikasi');

        KomentarLaporan::create([
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'isi_komentar' => 'Pesan lama sebelum laporan dibatalkan.',
        ]);

        // Batalkan laporan
        $laporan->update(['status' => 'dibatalkan', 'alasan_pembatalan' => 'Sudah diperbaiki warga.']);

        // Halaman tetap menampilkan riwayat lama (read-only), menutup form
        $response = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));
        $response->assertStatus(200)
            ->assertSee('Pesan lama sebelum laporan dibatalkan.')
            ->assertSee('Kolom komentar telah ditutup')
            ->assertDontSee('Kirim komentar');

        // POST komentar baru ditolak 403 Forbidden untuk warga maupun admin
        $this->actingAs($warga)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Komentar setelah batal'])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Admin komentar setelah batal'])
            ->assertStatus(403);

        $this->assertDatabaseCount('komentar_laporan', 1);
    }
}


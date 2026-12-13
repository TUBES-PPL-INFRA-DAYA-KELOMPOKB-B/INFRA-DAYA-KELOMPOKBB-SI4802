<?php

namespace Tests\Feature\PBI28;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiStatusLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function createLaporan(User $warga, string $status = 'menunggu_verifikasi'): LaporanKerusakan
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
            'judul' => 'Aspal Berlubang Simpang Dago',
            'deskripsi_kondisi' => 'Lubang cukup dalam dan membahayakan.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
        ]);
    }

    public function test_halaman_notifikasi_menampilkan_empty_state_saat_kosong(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $response = $this->actingAs($warga)->get(route('warga.notifikasi.index'));

        $response->assertStatus(200)
            ->assertSee('Notifikasi status laporan')
            ->assertSee('Kotak notifikasi')
            ->assertSee('Pengaturan')
            ->assertSee('0')
            ->assertSee('belum dibaca')
            ->assertSee('Tandai semua dibaca')
            ->assertSee('Belum ada notifikasi');
    }

    public function test_observer_memicu_notifikasi_otomatis_saat_status_laporan_dan_disposisi_berubah(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $laporan = $this->createLaporan($warga, 'menunggu_verifikasi');

        // 1. Admin memverifikasi laporan (diproses)
        $laporan->update(['status' => 'diproses']);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Laporan diverifikasi',
            'status_laporan' => 'diproses',
        ]);

        // 2. Admin menerbitkan disposisi ke petugas lapangan
        $disposisi = DisposisiPenugasan::create([
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'nomor_surat_tugas' => 'SPT/2026/001',
            'catatan_instruksi' => 'Segera perbaiki.',
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(3),
            'status_penugasan' => 'ditugaskan',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'judul' => 'Disposisi diterbitkan',
        ]);

        // 3. Petugas memulai perbaikan
        $disposisi->update(['status_penugasan' => 'sedang_dikerjakan']);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'judul' => 'Perbaikan dimulai',
        ]);

        // 4. Perbaikan selesai
        $laporan->update(['status' => 'selesai', 'selesai_at' => now()]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'judul' => 'Perbaikan selesai',
            'status_laporan' => 'selesai',
        ]);

        // 5. Uji laporan ditolak
        $laporanDitolak = $this->createLaporan($warga, 'menunggu_verifikasi');
        $laporanDitolak->update([
            'status' => 'ditolak',
            'alasan_penolakan' => 'Foto tidak jelas atau bukan infrastruktur publik.',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporanDitolak->id,
            'judul' => 'Laporan ditolak',
            'status_laporan' => 'ditolak',
        ]);
    }

    public function test_klik_notifikasi_menandai_dibaca_dan_redirect_ke_detail_laporan(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'menunggu_verifikasi');
        $laporan->update(['status' => 'diproses']);

        $notifikasi = Notifikasi::where('user_id', $warga->id)->firstOrFail();
        $this->assertNull($notifikasi->read_at);

        $response = $this->actingAs($warga)->post(route('warga.notifikasi.read', $notifikasi->id));

        $response->assertRedirect(route('warga.laporan.show', $laporan->id));
        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_tombol_tandai_semua_dibaca_hanya_mengubah_notifikasi_milik_sendiri(): void
    {
        $wargaA = User::factory()->create(['role' => 'warga']);
        $wargaB = User::factory()->create(['role' => 'warga']);

        $laporanA = $this->createLaporan($wargaA, 'menunggu_verifikasi');
        $laporanA->update(['status' => 'diproses']);
        $laporanA->update(['status' => 'selesai']);

        $laporanB = $this->createLaporan($wargaB, 'menunggu_verifikasi');
        $laporanB->update(['status' => 'diproses']);

        $this->assertEquals(2, Notifikasi::forUser($wargaA->id)->unread()->count());
        $this->assertEquals(1, Notifikasi::forUser($wargaB->id)->unread()->count());

        $response = $this->actingAs($wargaA)->post(route('warga.notifikasi.read-all'));

        $response->assertRedirect(route('warga.notifikasi.index'))
            ->assertSessionHas('success');

        $this->assertEquals(0, Notifikasi::forUser($wargaA->id)->unread()->count());
        // Notifikasi milik warga B tidak boleh ikut berubah
        $this->assertEquals(1, Notifikasi::forUser($wargaB->id)->unread()->count());
    }

    public function test_akses_lintas_akun_notifikasi_ditolak_403_forbidden(): void
    {
        $wargaA = User::factory()->create(['role' => 'warga']);
        $wargaB = User::factory()->create(['role' => 'warga']);

        $laporanA = $this->createLaporan($wargaA, 'menunggu_verifikasi');
        $laporanA->update(['status' => 'diproses']);

        $notifA = Notifikasi::where('user_id', $wargaA->id)->firstOrFail();

        $response = $this->actingAs($wargaB)->post(route('warga.notifikasi.read', $notifA->id));

        $response->assertStatus(403);
        $this->assertNull($notifA->fresh()->read_at);
    }

    public function test_tamu_dan_non_warga_dilarang_mengakses_halaman_notifikasi(): void
    {
        $this->get(route('warga.notifikasi.index'))
            ->assertRedirect(route('login'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('warga.notifikasi.index'))
            ->assertStatus(403);
    }

    public function test_sanitasi_xss_pada_output_notifikasi_blade(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'diproses');

        Notifikasi::create([
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => '<script>alert("xss")</script>Laporan diverifikasi',
            'pesan' => 'Pesan uji <img src=x onerror=alert(1)> untuk tiket '.$laporan->nomor_tiket,
            'status_laporan' => 'diproses',
        ]);

        $response = $this->actingAs($warga)->get(route('warga.notifikasi.index'));

        $response->assertStatus(200)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }
}

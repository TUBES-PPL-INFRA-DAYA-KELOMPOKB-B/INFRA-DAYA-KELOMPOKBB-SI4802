<?php

namespace Tests\Feature;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => '32.73.01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273011001',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'deskripsi' => 'Kerusakan permukaan jalan',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);
    }

    private function createSampleLaporan(User $warga, string $status = 'menunggu_verifikasi'): LaporanKerusakan
    {
        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261201-0001',
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Jalan Berlubang Depan Taman',
            'deskripsi_kondisi' => 'Lubang cukup dalam di jalur utama.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
        ]);
    }

    public function test_ac22_01_laporan_baru_memicu_notifikasi_untuk_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $laporan = $this->createSampleLaporan($warga);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $admin->id,
            'tipe' => Notifikasi::TIPE_ADUAN_BARU,
            'judul' => 'Aduan Baru Masuk',
            'tautan' => "/admin/verifikasi/{$laporan->id}",
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
    }

    public function test_tc22_01_ac22_02_perubahan_status_laporan_memicu_notifikasi_warga(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createSampleLaporan($warga, 'menunggu_verifikasi');

        $laporan->update(['status' => 'diproses']);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Status Laporan Berubah',
            'tautan' => "/warga/laporan/{$laporan->id}",
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $notif = Notifikasi::where('user_id', $warga->id)->latest('id')->first();
        $this->assertStringContainsString('Diproses', $notif->pesan);
    }

    public function test_fr22_03_ac22_03_disposisi_baru_memicu_notifikasi_petugas(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

        $laporan = $this->createSampleLaporan($warga, 'diproses');

        $disposisi = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-20261201-0001',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => now(),
            'catatan_instruksi' => 'Segera lakukan penambalan aspal.',
            'status_penugasan' => 'ditugaskan',
        ]);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $petugas->id,
            'tipe' => Notifikasi::TIPE_DISPOSISI_BARU,
            'judul' => 'Penugasan Baru',
            'tautan' => "/petugas/tugas/{$disposisi->id}",
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
    }

    public function test_tc22_02_ac22_04_badge_lonceng_menampilkan_jumlah_belum_dibaca(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Status Berubah 1',
            'pesan' => 'Pesan 1',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
        Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Status Berubah 2',
            'pesan' => 'Pesan 2',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.saya'));

        $response->assertOk();
        $response->assertSee('dusk="notifikasi-badge"', false);
        $response->assertSee('2');
    }

    public function test_tc22_03_ac22_05_ac22_06_klik_notifikasi_tandai_dibaca_dan_redirect(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createSampleLaporan($warga);

        $notif = Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Status Laporan Berubah',
            'pesan' => 'Laporan Anda sedang diproses.',
            'tautan' => "/warga/laporan/{$laporan->id}",
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $response = $this->actingAs($warga)->get(route('notifikasi.baca', $notif->id));

        $response->assertRedirect("/warga/laporan/{$laporan->id}");
        $this->assertDatabaseHas('notifikasi', [
            'id' => $notif->id,
            'status' => Notifikasi::STATUS_SUDAH_DIBACA,
        ]);
    }

    public function test_fr22_07_ac22_07_tandai_semua_sebagai_dibaca(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Notif A',
            'pesan' => 'Isi A',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
        Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Notif B',
            'pesan' => 'Isi B',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $response = $this->actingAs($warga)->post(route('notifikasi.tandai-semua'));

        $response->assertRedirect();
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->belumDibaca()->count());
    }

    public function test_tc22_04_ac22_08_akses_notifikasi_milik_user_lain_ditolak_403(): void
    {
        $userA = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $userB = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $notifUserA = Notifikasi::create([
            'user_id' => $userA->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Rahasia A',
            'pesan' => 'Notifikasi khusus User A',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $response = $this->actingAs($userB)->get(route('notifikasi.baca', $notifUserA->id));

        $response->assertForbidden();
        $this->assertDatabaseHas('notifikasi', [
            'id' => $notifUserA->id,
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
    }

    public function test_fr22_09_halaman_pusat_notifikasi_dan_pencarian(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Perbaikan Jembatan Dago',
            'pesan' => 'Status berubah menjadi Selesai',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
        Notifikasi::create([
            'user_id' => $warga->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Lampu Jalan Antapani',
            'pesan' => 'Menunggu Verifikasi',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_SUDAH_DIBACA,
        ]);

        $response = $this->actingAs($warga)->get(route('notifikasi.index', ['search' => 'Jembatan']));

        $response->assertOk();
        $response->assertSee('Perbaikan Jembatan Dago');
        $notifikasiList = $response->viewData('notifikasiList');
        $this->assertCount(1, $notifikasiList);
        $this->assertSame('Perbaikan Jembatan Dago', $notifikasiList->first()->judul);
    }

    public function test_integritas_foreign_key_notifikasi_cascade_delete(): void
    {
        $user = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $notif = Notifikasi::create([
            'user_id' => $user->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Uji Cascade',
            'pesan' => 'Harus terhapus saat user dihapus',
            'tautan' => '/warga/laporan-saya',
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $user->delete();

        $this->assertDatabaseMissing('notifikasi', ['id' => $notif->id]);
    }
}

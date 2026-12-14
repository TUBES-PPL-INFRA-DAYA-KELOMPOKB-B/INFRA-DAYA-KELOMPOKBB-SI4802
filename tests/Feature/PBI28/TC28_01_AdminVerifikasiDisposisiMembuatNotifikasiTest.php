<?php

namespace Tests\Feature\PBI28;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC28_01_AdminVerifikasiDisposisiMembuatNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc28_01_admin_verifikasi_dan_disposisi_membuat_notifikasi_untuk_warga_dan_petugas(): void
    {
        $warga = User::factory()->create(['email' => 'warga1@bandung.test', 'role' => 'warga']);
        $petugas = User::factory()->create(['email' => 'petugas1@dsdabm.bandung.go.id', 'role' => 'petugas']);
        $admin = User::factory()->create(['email' => 'admin@dsdabm.bandung.go.id', 'role' => 'admin']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Aspal Berlubang Simpang Dago',
            'deskripsi_kondisi' => 'Lubang cukup dalam.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'tinggi',
        ]);

        // ADM1 mengubah status LAP1 menjadi Diproses dan menyimpan penugasan ke PET1
        $laporan->update(['status' => 'diproses']);

        DisposisiPenugasan::create([
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'nomor_surat_tugas' => 'SPT/2026/001',
            'catatan_instruksi' => 'Segera perbaiki.',
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(3),
            'status_penugasan' => 'ditugaskan',
        ]);

        // Notifikasi untuk W1 (info progres)
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Laporan diverifikasi',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'judul' => 'Disposisi diterbitkan',
        ]);

        // Notifikasi untuk PET1 (tugas baru)
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $petugas->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Penugasan lapangan baru',
        ]);
    }
}


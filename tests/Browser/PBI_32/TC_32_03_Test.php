<?php

namespace Tests\Browser\PBI_32;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-32.3
 * Jenis       : Normal
 * Skenario    : Laporan berstatus Selesai (meski melewati target), Menunggu Verifikasi, dan Ditolak tidak tampil.
 * Test Case   : TC-32-03
 */
class TC_32_03_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: laporan selesai ditolak dan menunggu tidak tampil di tabel terlambat (PBI-32)
    public function test_laporan_selesai_ditolak_dan_menunggu_tidak_tampil_di_tabel_terlambat(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3203.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3203.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3203.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3203', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3203',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Penerangan Jalan Umum',
            'deskripsi' => 'Lampu PJU',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 48,
            'updated_by' => $admin->id,
        ]);

        $old = now()->subHours(120);

        // Laporan Selesai (meski terlambat)
        $lDone = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3203-DONE',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Selesai Terlambat',
            'deskripsi_kondisi' => 'Sudah selesai.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => now(),
        ]);
        $lDone->timestamps = false;
        $lDone->created_at = $old;
        $lDone->updated_at = $old;
        $lDone->save();

        $dDone = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3203-DONE',
            'laporan_id' => $lDone->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $old)->addHours(4),
            'tenggat_waktu' => (clone $old)->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Selesai.',
            'status_penugasan' => 'selesai',
        ]);
        HasilPerbaikan::create([
            'disposisi_id' => $dDone->id,
            'petugas_id' => $petugas->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'catatan_perbaikan' => 'Sudah selesai.',
            'tanggal_selesai' => now(),
        ]);

        // Laporan Menunggu Verifikasi & Ditolak
        foreach (['menunggu_verifikasi', 'ditolak'] as $status) {
            $lap = LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-3203-'.substr(strtoupper($status), 0, 4).'-'.rand(100, 999),
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => 'Laporan '.$status,
                'deskripsi_kondisi' => 'Non-diproses.',
                'latitude' => -6.8900000,
                'longitude' => 107.6100000,
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $status,
                'prioritas' => 'sedang',
            ]);
            $lap->timestamps = false;
            $lap->created_at = $old;
            $lap->updated_at = $old;
            $lap->save();
        }

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Tabel Tugas Terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-jumlah-terlambat', '0')
                ->assertSeeIn('@tugas-terlambat-empty', 'Tidak ada laporan terlambat')
                ->assertMissing('@table-tugas-terlambat')
                ->pause(1200);
        });
    }
}


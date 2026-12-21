<?php

namespace Tests\Browser\PBI_32;

use App\Models\DisposisiPenugasan;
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
 * ID Scenario : T-32.2
 * Jenis       : Normal
 * Skenario    : Laporan berstatus Diproses yang belum melewati target tidak tampil pada tabel terlambat.
 * Test Case   : TC-32-02
 */
class TC_32_02_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: laporan diproses belum melewati target tidak tampil (PBI-32)
    public function test_laporan_diproses_belum_melewati_target_tidak_tampil(): void
    {
        $pimpinan = User::factory()->create([
            'email' => 'pimpinan.3202.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'email' => 'admin.3202.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3202.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3202.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3202', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3202',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Saluran air',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 72,
            'updated_by' => $admin->id,
        ]);

        // Baru berjalan 10 jam (< 72 jam target)
        $createdAt = now()->subHours(10);
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3202-ONTIME',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Drainase Masih Dalam Target',
            'deskripsi_kondisi' => 'Uji TC-32-02.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
        ]);
        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3202-001',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $createdAt)->addHours(2),
            'tenggat_waktu' => (clone $createdAt)->addDays(3)->toDateString(),
            'catatan_instruksi' => 'Kerjakan.',
            'status_penugasan' => 'sedang_dikerjakan',
        ]);

        $this->browse(function (Browser $browser) use ($pimpinan) {
            $browser->loginAs($pimpinan)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('Tabel Tugas Terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-jumlah-terlambat', '0')
                ->assertSeeIn('@tugas-terlambat-empty', 'Tidak ada laporan terlambat')
                ->assertMissing('@table-tugas-terlambat')
                ->pause(1200);
        });
    }
}


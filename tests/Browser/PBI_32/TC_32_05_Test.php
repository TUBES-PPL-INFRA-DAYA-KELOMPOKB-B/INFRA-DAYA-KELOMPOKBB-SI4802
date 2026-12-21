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
 * ID Scenario : T-32.5
 * Jenis       : Normal
 * Skenario    : Target SLA diubah di PBI-33 sehingga laporan tidak terlambat -> hilang dari tabel setelah muat ulang.
 * Test Case   : TC-32-05
 */
class TC_32_05_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: target diubah membuat laporan hilang dari tabel terlambat (PBI-32)
    public function test_target_diubah_membuat_laporan_hilang_dari_tabel_terlambat(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3205.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3205.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3205.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3205', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3205',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jembatan / Tanggul Air',
            'deskripsi' => 'Kerusakan jembatan',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        $sla = SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 48,
            'updated_by' => $admin->id,
        ]);

        // Berjalan 60 jam (melewati target awal 48 jam)
        $createdAt = now()->subHours(60);
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3205-TARGET',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jembatan Dago Uji Target',
            'deskripsi_kondisi' => 'Uji TC-32-05.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'kritis',
        ]);
        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3205-001',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $createdAt)->addHours(4),
            'tenggat_waktu' => (clone $createdAt)->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Kerjakan.',
            'status_penugasan' => 'sedang_dikerjakan',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $sla) {
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Tabel Tugas Terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@table-tugas-terlambat', 'INFRA-3205-TARGET');

            // Naikkan target menjadi 72 jam
            $sla->update(['target_selesai_jam' => 72]);

            $browser->visit(route('sla.index'))
                ->waitForText('Tidak ada laporan terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-jumlah-terlambat', '0')
                ->assertMissing('@table-tugas-terlambat');
        });
    }
}


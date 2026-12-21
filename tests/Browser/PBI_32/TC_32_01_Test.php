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
 * ID Scenario : T-32.1
 * Jenis       : Normal
 * Skenario    : Laporan berstatus Diproses melewati target tampil dengan keterlambatan yang benar.
 * Test Case   : TC-32-01
 */
class TC_32_01_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: laporan diproses melewati target tampil dengan keterlambatan benar (PBI-32)
    public function test_laporan_diproses_melewati_target_tampil_dengan_keterlambatan_benar(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3201.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'name' => 'Asep Sunandar',
            'email' => 'petugas.3201.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3201.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3201', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3201',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 48,
            'updated_by' => $admin->id,
        ]);

        // Dibuat 101 jam lalu dengan target 48 jam -> terlambat 53 jam = 2 hari 5 jam
        $createdAt = now()->subHours(101);
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3201-LATE',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Aspal Amblas Dago Atas',
            'deskripsi_kondisi' => 'Uji TC-32-01.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);
        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3201-001',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $createdAt)->addHours(4),
            'tenggat_waktu' => (clone $createdAt)->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Segera tangani.',
            'status_penugasan' => 'sedang_dikerjakan',
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Tabel Tugas Terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-jumlah-terlambat', '1')
                ->assertSeeIn('@table-tugas-terlambat', 'INFRA-3201-LATE')
                ->assertSeeIn('@table-tugas-terlambat', 'Aspal Amblas Dago Atas')
                ->assertSeeIn('@table-tugas-terlambat', 'Asep Sunandar')
                ->assertSeeIn('@table-tugas-terlambat', '2 hari 5 jam')
                ->pause(1200);
        });
    }
}


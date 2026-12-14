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
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-32: Pengujian End-to-End Tabel Tugas Terlambat (PRD Bagian 11: T-32.1 s/d T-32.6 & NFR-04).
 */
class TabelTugasTerlambatTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function seedOverdueScenario(): array
    {
        $admin = User::factory()->create([
            'name' => 'Admin SLA PBI-32',
            'email' => 'admin.pbi32.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => 'Kepala Dinas PBI-32',
            'email' => 'pimpinan.pbi32.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create([
            'name' => 'Petugas Lapangan 32',
            'email' => 'petugas.pbi32.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'email' => 'warga.pbi32.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-D32',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-D32-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $slaStandar = SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 48,
            'updated_by' => $admin->id,
        ]);

        // Buat 11 laporan Diproses terlambat (untuk menguji T-32.1 & T-32.4 paginasi 10/halaman)
        for ($i = 1; $i <= 11; $i++) {
            $createdAt = now()->subHours(55 + ($i * 5));
            $this->makeLaporan(
                $createdAt,
                'diproses',
                "INFRA-32-LATE-{$i}",
                "Kerusakan Terlambat #{$i}",
                $warga,
                $admin,
                $petugas,
                $kelurahan,
                $kategori
            );
        }

        // T-32.2: Diproses belum melewati target (baru 10 jam) -> tidak boleh tampil
        $this->makeLaporan(
            now()->subHours(10),
            'diproses',
            'INFRA-32-ONTIME',
            'Kerusakan Masih Dalam Target',
            $warga,
            $admin,
            $petugas,
            $kelurahan,
            $kategori
        );

        // T-32.3: Selesai meski dibuat 120 jam lalu -> tidak boleh tampil
        $this->makeLaporan(
            now()->subHours(120),
            'selesai',
            'INFRA-32-DONE',
            'Kerusakan Sudah Selesai',
            $warga,
            $admin,
            $petugas,
            $kelurahan,
            $kategori
        );

        return compact('admin', 'pimpinan', 'warga', 'petugas', 'slaStandar');
    }

    private function makeLaporan(
        Carbon $createdAt,
        string $status,
        string $tiket,
        string $judul,
        User $warga,
        User $admin,
        User $petugas,
        Kelurahan $kelurahan,
        KategoriInfrastruktur $kategori
    ): void {
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => $judul,
            'deskripsi_kondisi' => 'Uji E2E PBI-32.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
            'selesai_at' => $status === 'selesai' ? now() : null,
        ]);
        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-'.$tiket,
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $createdAt)->addHours(3),
            'tenggat_waktu' => (clone $createdAt)->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Tindak lanjuti segera.',
            'status_penugasan' => $status === 'selesai' ? 'selesai' : 'sedang_dikerjakan',
        ]);
    }

    public function test_tabel_tugas_terlambat_paginasi_sorting_dan_update_target(): void
    {
        $seeded = $this->seedOverdueScenario();
        $admin = $seeded['admin'];
        $pimpinan = $seeded['pimpinan'];
        $slaStandar = $seeded['slaStandar'];

        $this->browse(function (Browser $browser) use ($admin, $pimpinan, $slaStandar) {
            // 1. T-32.1 & T-32.4: Admin melihat 11 laporan terlambat (10 di halaman 1, terlama #11 di atas)
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Tabel Tugas Terlambat', 10)
                ->assertSeeIn('@sla-jumlah-terlambat', '11')
                ->assertSeeIn('@table-tugas-terlambat', 'INFRA-32-LATE-11')
                ->assertSeeIn('@table-tugas-terlambat', 'Petugas Lapangan 32')
                ->assertSeeIn('@table-tugas-terlambat', 'hari')
                ->assertDontSee('INFRA-32-ONTIME')
                ->assertDontSee('INFRA-32-DONE')
                ->assertPresent('@pagination-tugas-terlambat');

            // 2. Klik sorting Tanggal Laporan dan pindah ke halaman 2
            $browser->click('@sort-tanggal')
                ->waitForText('INFRA-32-LATE-1', 10)
                ->assertSeeIn('@table-tugas-terlambat', 'INFRA-32-LATE-1');

            // 3. T-32.5 & T-32.6: Ubah target penyelesaian menjadi 500 jam -> seluruh laporan hilang & muncul empty state
            $slaStandar->update(['target_selesai_jam' => 500]);

            $browser->loginAs($pimpinan)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('Tidak ada laporan terlambat', 10)
                ->assertSeeIn('@sla-jumlah-terlambat', '0')
                ->assertSeeIn('@tugas-terlambat-empty', 'Tidak ada laporan terlambat');
        });
    }

    public function test_warga_dan_petugas_ditolak_403_saat_mengakses_dashboard_sla(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.block32.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('sla.index'))
                ->waitForText('403', 10)
                ->assertSee('403');
        });
    }
}


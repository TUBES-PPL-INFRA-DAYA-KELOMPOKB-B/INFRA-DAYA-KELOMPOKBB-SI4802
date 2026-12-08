<?php

namespace Tests\Browser\PBI_31;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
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
 * PBI-31: Pengujian End-to-End Grafik Capaian SLA (PRD Bagian 11: T-31.1 s/d T-31.5 & NFR-04).
 */
class GrafikCapaianSlaTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function seedDatasetPbi31(): array
    {
        $admin = User::factory()->create([
            'name' => 'Admin DSDABM SLA',
            'email' => 'admin.sla31.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => 'Kepala Dinas DSDABM',
            'email' => 'pimpinan.sla31.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create([
            'email' => 'petugas.sla31.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'email' => 'warga.sla31.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-D31',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-D31-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan kota',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategoriJalan->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 72,
            'updated_by' => $admin->id,
        ]);

        $baseRecent = now()->subDays(3)->startOfDay()->addHours(8);

        // T-31.1 & T-31.2: 10 laporan terukur (8 memenuhi termasuk 1 tepat sama dengan target, 2 melewati)
        for ($i = 1; $i <= 8; $i++) {
            $responJam = $i === 8 ? 24 : 8; // #8 tepat sama dengan target (T-31.2)
            $selesaiJam = $i === 8 ? 72 : 48;
            $this->makeLaporan($baseRecent, 'selesai', $warga, $admin, $petugas, $kelurahan, $kategoriJalan, $responJam, $selesaiJam, "OK-{$i}");
        }

        for ($i = 1; $i <= 2; $i++) {
            $this->makeLaporan($baseRecent, 'selesai', $warga, $admin, $petugas, $kelurahan, $kategoriJalan, 36, 96, "LATE-{$i}");
        }

        // T-31.5: Laporan Menunggu Verifikasi & Ditolak tidak boleh dihitung
        $this->makeLaporan($baseRecent, 'menunggu_verifikasi', $warga, $admin, $petugas, $kelurahan, $kategoriJalan, null, null, 'WAIT-1');
        $this->makeLaporan($baseRecent, 'ditolak', $warga, $admin, $petugas, $kelurahan, $kategoriJalan, null, null, 'REJ-1');

        return compact('admin', 'pimpinan', 'warga', 'petugas');
    }

    private function makeLaporan(
        Carbon $createdAt,
        string $status,
        User $warga,
        User $admin,
        User $petugas,
        Kelurahan $kelurahan,
        KategoriInfrastruktur $kategori,
        ?int $responJam,
        ?int $selesaiJam,
        string $suffix
    ): void {
        $selesaiAt = $selesaiJam !== null ? (clone $createdAt)->addHours($selesaiJam) : null;

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-31-'.$suffix.'-'.uniqid(),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan SLA '.$suffix,
            'deskripsi_kondisi' => 'Pengujian E2E Dashboard SLA.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
            'selesai_at' => $selesaiAt,
        ]);
        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        if ($responJam !== null) {
            $disposisi = DisposisiPenugasan::create([
                'nomor_surat_tugas' => 'SPT-31-'.$suffix.'-'.uniqid(),
                'laporan_id' => $laporan->id,
                'admin_id' => $admin->id,
                'petugas_id' => $petugas->id,
                'tanggal_disposisi' => (clone $createdAt)->addHours($responJam),
                'tenggat_waktu' => (clone $createdAt)->addHours(72)->toDateString(),
                'catatan_instruksi' => 'Perbaiki sesuai SLA.',
                'status_penugasan' => 'selesai',
            ]);

            if ($selesaiAt !== null) {
                HasilPerbaikan::create([
                    'disposisi_id' => $disposisi->id,
                    'petugas_id' => $petugas->id,
                    'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
                    'catatan_perbaikan' => 'Perbaikan selesai.',
                    'tanggal_selesai' => $selesaiAt,
                ]);
            }
        }
    }

    public function test_admin_dan_pimpinan_melihat_grafik_capaian_80_persen_dan_memfilter_periode(): void
    {
        $seeded = $this->seedDatasetPbi31();
        $admin = $seeded['admin'];
        $pimpinan = $seeded['pimpinan'];

        $this->browse(function (Browser $browser) use ($admin, $pimpinan) {
            // 1. Admin membuka /sla (T-31.1, T-31.2, T-31.5)
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->assertSeeIn('@sla-total-terukur', '10')
                ->assertSeeIn('@sla-memenuhi', '8')
                ->assertSeeIn('@sla-melewati', '2')
                ->assertSeeIn('@sla-capaian-persen', '80%')
                ->waitFor('#slaCategoryBarChart[data-rendered="true"]', 10)
                ->waitFor('#slaComplianceDonutChart[data-rendered="true"]', 10);

            // 2. Pimpinan membuka /pimpinan/sla -> melihat data & grafik identik
            $browser->loginAs($pimpinan)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->assertPathIs('/pimpinan/sla')
                ->assertSeeIn('@sla-capaian-persen', '80%')
                ->waitFor('#slaCategoryBarChart[data-rendered="true"]', 10)
                ->waitFor('#slaComplianceDonutChart[data-rendered="true"]', 10);

            // 3. Filter periode kustom tanpa data (T-31.3 & T-31.4)
            $browser->select('@sla-filter-periode', 'kustom')
                ->waitFor('@sla-tanggal-mulai', 5)
                ->script("document.getElementById('sla_tanggal_mulai').value = '2024-01-01'; document.getElementById('sla_tanggal_akhir').value = '2024-01-31';");

            $browser->click('@sla-filter-submit')
                ->waitForText('Tidak ada data pada periode ini', 10)
                ->assertSeeIn('@sla-total-terukur', '0')
                ->assertSeeIn('@sla-capaian-persen', 'Tidak ada data');

            // 4. Reset filter kembali ke default 30 hari terakhir
            $browser->click('@sla-filter-reset')
                ->waitForText('80%', 10)
                ->assertSeeIn('@sla-capaian-persen', '80%');
        });
    }

    public function test_warga_dan_petugas_ditolak_403_saat_mengakses_dashboard_sla(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.block31.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create([
            'email' => 'petugas.block31.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga, $petugas) {
            $browser->loginAs($warga)
                ->visit(route('sla.index'))
                ->waitForText('403', 10)
                ->assertSee('403');

            $browser->loginAs($petugas)
                ->visit(route('sla.index'))
                ->waitForText('403', 10)
                ->assertSee('403');
        });
    }
}

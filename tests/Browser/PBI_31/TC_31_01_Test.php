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
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-31.1
 * Jenis       : Normal
 * Skenario    : Data uji 10 laporan terukur, 8 memenuhi target -> kartu menampilkan 80% dan grafik ter-render.
 * Test Case   : TC-31-01
 */
class TC_31_01_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sepuluh laporan terukur delapan memenuhi menampilkan 80 persen (PBI-31)
    public function test_sepuluh_laporan_terukur_delapan_memenuhi_menampilkan_80_persen(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3101.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3101.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3101.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3101', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3101',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan kota',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 72,
            'updated_by' => $admin->id,
        ]);

        $base = now()->subDays(4)->startOfDay()->addHours(8);

        for ($i = 1; $i <= 10; $i++) {
            $memenuhi = $i <= 8;
            $responJam = $memenuhi ? 8 : 36;
            $selesaiJam = $memenuhi ? 48 : 96;
            $selesaiAt = (clone $base)->addHours($selesaiJam);

            $laporan = LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-3101-'.$i.'-'.uniqid(),
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => "Laporan Uji SLA #{$i}",
                'deskripsi_kondisi' => 'Pengujian PBI-31 TC-31-01.',
                'latitude' => -6.8900000,
                'longitude' => 107.6100000,
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => 'selesai',
                'prioritas' => 'tinggi',
                'selesai_at' => $selesaiAt,
            ]);
            $laporan->timestamps = false;
            $laporan->created_at = $base;
            $laporan->updated_at = $base;
            $laporan->save();

            $disposisi = DisposisiPenugasan::create([
                'nomor_surat_tugas' => 'SPT-3101-'.$i.'-'.uniqid(),
                'laporan_id' => $laporan->id,
                'admin_id' => $admin->id,
                'petugas_id' => $petugas->id,
                'tanggal_disposisi' => (clone $base)->addHours($responJam),
                'tenggat_waktu' => (clone $base)->addDays(3)->toDateString(),
                'catatan_instruksi' => 'Perbaiki segera.',
                'status_penugasan' => 'selesai',
            ]);

            HasilPerbaikan::create([
                'disposisi_id' => $disposisi->id,
                'petugas_id' => $petugas->id,
                'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
                'catatan_perbaikan' => 'Selesai.',
                'tanggal_selesai' => $selesaiAt,
            ]);
        }

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-total-terukur', '10')
                ->assertSeeIn('@sla-memenuhi', '8')
                ->assertSeeIn('@sla-melewati', '2')
                ->assertSeeIn('@sla-capaian-persen', '80%')
                ->waitFor('#slaCategoryBarChart[data-rendered="true"]', 10)
                ->waitFor('#slaComplianceDonutChart[data-rendered="true"]', 10)
                ->pause(1200);
        });
    }
}


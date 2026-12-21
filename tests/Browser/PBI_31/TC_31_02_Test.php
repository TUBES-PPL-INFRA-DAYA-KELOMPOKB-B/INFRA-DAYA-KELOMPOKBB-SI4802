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
 * ID Scenario : T-31.2
 * Jenis       : Normal
 * Skenario    : Waktu aktual tepat sama dengan target dihitung memenuhi SLA (100%).
 * Test Case   : TC-31-02
 */
class TC_31_02_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: waktu aktual tepat sama dengan target memenuhi sla (PBI-31)
    public function test_waktu_aktual_tepat_sama_dengan_target_memenuhi_sla(): void
    {
        $pimpinan = User::factory()->create([
            'email' => 'pimpinan.3102.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'email' => 'admin.3102.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3102.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3102.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3102', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3102',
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
            'target_respon_jam' => 12,
            'target_selesai_jam' => 48,
            'updated_by' => $admin->id,
        ]);

        $createdAt = now()->subDays(3)->startOfDay()->addHours(9);
        $selesaiAt = (clone $createdAt)->addHours(48);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3102-'.uniqid(),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Drainase Tepat Batas SLA',
            'deskripsi_kondisi' => 'Pengujian PBI-31 TC-31-02.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => $selesaiAt,
        ]);
        $laporan->timestamps = false;
        $laporan->created_at = $createdAt;
        $laporan->updated_at = $createdAt;
        $laporan->save();

        $disposisi = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3102-'.uniqid(),
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $createdAt)->addHours(12), // tepat 12 jam
            'tenggat_waktu' => (clone $createdAt)->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Perbaiki segera.',
            'status_penugasan' => 'selesai',
        ]);

        HasilPerbaikan::create([
            'disposisi_id' => $disposisi->id,
            'petugas_id' => $petugas->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'catatan_perbaikan' => 'Selesai pas 48 jam.',
            'tanggal_selesai' => $selesaiAt, // tepat 48 jam
        ]);

        $this->browse(function (Browser $browser) use ($pimpinan) {
            $browser->loginAs($pimpinan)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-total-terukur', '1')
                ->assertSeeIn('@sla-memenuhi', '1')
                ->assertSeeIn('@sla-capaian-persen', '100%')
                ->assertSeeIn('@sla-capaian-respon', '100%')
                ->pause(1200);
        });
    }
}


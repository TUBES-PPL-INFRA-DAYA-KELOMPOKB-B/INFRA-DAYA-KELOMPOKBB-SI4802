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
 * ID Scenario : T-31.5
 * Jenis       : Normal
 * Skenario    : Laporan berstatus Menunggu Verifikasi dan Ditolak tidak dihitung dalam capaian SLA.
 * Test Case   : TC-31-05
 */
class TC_31_05_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: laporan menunggu verifikasi dan ditolak tidak dihitung (PBI-31)
    public function test_laporan_menunggu_verifikasi_dan_ditolak_tidak_dihitung(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3105.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3105.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3105.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3105', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3105',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jembatan / Tanggul Air',
            'deskripsi' => 'Kerusakan jembatan',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 72,
            'updated_by' => $admin->id,
        ]);

        $now = now()->subDays(2);

        // 1 laporan Menunggu Verifikasi & 1 laporan Ditolak (tidak dihitung)
        foreach (['menunggu_verifikasi', 'ditolak'] as $status) {
            $lap = LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-3105-'.substr($status, 0, 3).'-'.rand(1000, 9999),
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => 'Laporan '.$status,
                'deskripsi_kondisi' => 'Tidak dihitung dalam SLA.',
                'latitude' => -6.8900000,
                'longitude' => 107.6100000,
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $status,
                'prioritas' => 'kritis',
            ]);
            $lap->timestamps = false;
            $lap->created_at = $now;
            $lap->updated_at = $now;
            $lap->save();
        }

        // Hanya 1 laporan Selesai tepat waktu (harus tampil total terukur = 1, capaian = 100%)
        $selesaiAt = (clone $now)->addHours(20);
        $lOk = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3105-OK-'.uniqid(),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jembatan Tuntas Tepat Waktu',
            'deskripsi_kondisi' => 'Laporan terukur.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'kritis',
            'selesai_at' => $selesaiAt,
        ]);
        $lOk->timestamps = false;
        $lOk->created_at = $now;
        $lOk->updated_at = $now;
        $lOk->save();

        $disp = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3105-'.uniqid(),
            'laporan_id' => $lOk->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $now)->addHours(4),
            'tenggat_waktu' => (clone $now)->addDays(3)->toDateString(),
            'catatan_instruksi' => 'Segera tangani.',
            'status_penugasan' => 'selesai',
        ]);
        HasilPerbaikan::create([
            'disposisi_id' => $disp->id,
            'petugas_id' => $petugas->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'catatan_perbaikan' => 'Tuntas.',
            'tanggal_selesai' => $selesaiAt,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-total-terukur', '1')
                ->assertSeeIn('@sla-memenuhi', '1')
                ->assertSeeIn('@sla-capaian-persen', '100%')
                ->pause(1200);
        });
    }
}


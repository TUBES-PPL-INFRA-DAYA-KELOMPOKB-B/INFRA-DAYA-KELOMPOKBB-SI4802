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
 * ID Scenario : T-31.3
 * Jenis       : Normal
 * Skenario    : Ganti filter periode memperbarui kartu dan grafik sesuai periode.
 * Test Case   : TC-31-03
 */
class TC_31_03_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: ganti filter periode memperbarui kartu dan grafik (PBI-31)
    public function test_ganti_filter_periode_memperbarui_kartu_dan_grafik(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3103.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'email' => 'petugas.3103.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3103.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3103', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3103',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Penerangan Jalan Umum',
            'deskripsi' => 'Lampu jalan mati',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 72,
            'updated_by' => $admin->id,
        ]);

        // Laporan 1: 2 hari lalu -> memenuhi (100% di 7 hari terakhir)
        $t1 = now()->subDays(2)->startOfDay()->addHours(8);
        $l1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3103-1-'.uniqid(),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'PJU Mati Baru',
            'deskripsi_kondisi' => 'Uji filter 7 hari.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => (clone $t1)->addHours(24),
        ]);
        $l1->timestamps = false;
        $l1->created_at = $t1;
        $l1->updated_at = $t1;
        $l1->save();

        $d1 = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3103-1-'.uniqid(),
            'laporan_id' => $l1->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $t1)->addHours(4),
            'tenggat_waktu' => (clone $t1)->addDays(3)->toDateString(),
            'catatan_instruksi' => 'Perbaiki.',
            'status_penugasan' => 'selesai',
        ]);
        HasilPerbaikan::create([
            'disposisi_id' => $d1->id,
            'petugas_id' => $petugas->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'catatan_perbaikan' => 'Selesai cepat.',
            'tanggal_selesai' => (clone $t1)->addHours(24),
        ]);

        // Laporan 2: 20 hari lalu -> melewati (sehingga di 30 hari terakhir menjadi 50%)
        $t2 = now()->subDays(20)->startOfDay()->addHours(8);
        $l2 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-3103-2-'.uniqid(),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'PJU Mati Lama',
            'deskripsi_kondisi' => 'Uji filter 30 hari.',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => (clone $t2)->addHours(120),
        ]);
        $l2->timestamps = false;
        $l2->created_at = $t2;
        $l2->updated_at = $t2;
        $l2->save();

        $d2 = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-3103-2-'.uniqid(),
            'laporan_id' => $l2->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => (clone $t2)->addHours(36),
            'tenggat_waktu' => (clone $t2)->addDays(3)->toDateString(),
            'catatan_instruksi' => 'Perbaiki.',
            'status_penugasan' => 'selesai',
        ]);
        HasilPerbaikan::create([
            'disposisi_id' => $d2->id,
            'petugas_id' => $petugas->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'catatan_perbaikan' => 'Selesai terlambat.',
            'tanggal_selesai' => (clone $t2)->addHours(120),
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            // Default 30 hari terakhir -> 2 laporan, 50%
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-total-terukur', '2')
                ->assertSeeIn('@sla-capaian-persen', '50%');

            // Ganti ke 7 hari terakhir -> 1 laporan, 100%
            $browser->select('@sla-filter-periode', '7_hari')
                ->click('@sla-filter-submit')
                ->waitForText('100%', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-total-terukur', '1')
                ->assertSeeIn('@sla-capaian-persen', '100%')
                ->waitFor('#slaCategoryBarChart[data-rendered="true"]', 10);
        });
    }
}


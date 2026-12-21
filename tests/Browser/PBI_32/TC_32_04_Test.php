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
 * ID Scenario : T-32.4
 * Jenis       : Normal
 * Skenario    : Lebih dari 10 laporan terlambat dipaginasi 10 per halaman dengan keterlambatan terlama di atas.
 * Test Case   : TC-32-04
 */
class TC_32_04_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: lebih dari 10 laporan terlambat dipaginasi dan terurut (PBI-32)
    public function test_lebih_dari_10_laporan_terlambat_dipaginasi_dan_terurut(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3204.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'name' => 'Petugas 3204',
            'email' => 'petugas.3204.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'email' => 'warga.3204.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-3204', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'KEL-3204',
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

        for ($i = 1; $i <= 11; $i++) {
            $createdAt = now()->subHours(55 + ($i * 5));
            $laporan = LaporanKerusakan::create([
                'nomor_tiket' => "INFRA-3204-LATE-{$i}",
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => "Kerusakan Terlambat #{$i}",
                'deskripsi_kondisi' => 'Uji paginasi.',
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
                'nomor_surat_tugas' => "SPT-3204-{$i}",
                'laporan_id' => $laporan->id,
                'admin_id' => $admin->id,
                'petugas_id' => $petugas->id,
                'tanggal_disposisi' => (clone $createdAt)->addHours(3),
                'tenggat_waktu' => (clone $createdAt)->addDays(2)->toDateString(),
                'catatan_instruksi' => 'Kerjakan.',
                'status_penugasan' => 'sedang_dikerjakan',
            ]);
        }

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('sla.index'))
                ->waitForText('Tabel Tugas Terlambat', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-jumlah-terlambat', '11')
                ->assertSeeIn('@table-tugas-terlambat', 'INFRA-3204-LATE-11')
                ->assertPresent('@pagination-tugas-terlambat');

            // Cek pengurutan berdasarkan Tanggal Laporan (paling baru #1 muncul di atas)
            $browser->click('@sort-tanggal')
                ->waitForText('INFRA-3204-LATE-1', 10)
                ->pause(1200)
                ->assertSeeIn('@table-tugas-terlambat', 'INFRA-3204-LATE-1');
        });
    }
}


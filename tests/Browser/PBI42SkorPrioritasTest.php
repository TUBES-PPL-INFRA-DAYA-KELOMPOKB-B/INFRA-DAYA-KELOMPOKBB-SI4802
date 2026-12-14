<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\UpvoteService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian End-to-End (E2E) Laravel Dusk untuk PBI-42: Perhitungan Skor Prioritas.
 */
class PBI42SkorPrioritasTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function createSetupData(): array
    {
        $admin = User::factory()->create([
            'name' => 'Admin Verifikator PBI42',
            'email' => 'admin.pbi42.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $warga1 = User::factory()->create([
            'name' => 'Warga Pelapor',
            'email' => 'pelapor.pbi42.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $warga2 = User::factory()->create([
            'name' => 'Warga Pendukung',
            'email' => 'pendukung.pbi42.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-D42',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-D42-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategoriKritis = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jembatan Retak',
            'deskripsi' => 'Kerusakan struktural jembatan',
            'tingkat_keparahan_default' => 'kritis', // bobot = 4
        ]);

        $kategoriRendah = KategoriInfrastruktur::create([
            'nama_kategori' => 'Marka Jalan Pudar',
            'deskripsi' => 'Pemeliharaan marka',
            'tingkat_keparahan_default' => 'rendah', // bobot = 1
        ]);

        $laporanTinggi = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-4201',
            'warga_id' => $warga1->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategoriKritis->id,
            'judul' => 'Jembatan Dago Retak Kritis',
            'deskripsi_kondisi' => 'Retakan struktur pada pilar jembatan.',
            'latitude' => -6.8850,
            'longitude' => 107.6130,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample1.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);

        $laporanRendah = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-4202',
            'warga_id' => $warga1->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategoriRendah->id,
            'judul' => 'Marka Zebra Cross Pudar',
            'deskripsi_kondisi' => 'Cat marka penyeberangan mulai memudar.',
            'latitude' => -6.8860,
            'longitude' => 107.6140,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample2.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'rendah',
        ]);

        return compact('admin', 'warga1', 'warga2', 'kategoriKritis', 'kategoriRendah', 'laporanTinggi', 'laporanRendah');
    }

    /**
     * Skenario 1: Admin melihat skor pada daftar & detail, mengurutkan berdasarkan skor,
     * melihat pembaruan skor saat faktor berubah, dan memastikan prioritas akhir tetap wewenang Admin.
     */
    public function test_admin_can_view_sort_recalculate_score_and_retain_final_priority_authority(): void
    {
        $data = $this->createSetupData();
        $lapTinggi = $data['laporanTinggi']->fresh();
        $lapRendah = $data['laporanRendah']->fresh();

        $skorAwalTinggi = number_format((float) $lapTinggi->skor_prioritas, 2);

        $this->browse(function (Browser $browser) use ($data, $lapTinggi, $lapRendah, $skorAwalTinggi) {
            // 1. Admin login dan membuka daftar laporan
            $browser->loginAs($data['admin'])
                ->visit(route('admin.verifikasi.index'))
                ->assertSee('Daftar Aduan Kerusakan Infrastruktur')
                ->assertSee('Skor Pendukung')
                ->assertSeeIn("@skor-prioritas-{$lapTinggi->id}", $skorAwalTinggi)
                // 2. Uji pengurutan berdasarkan skor tertinggi
                ->select('@select-sort-verifikasi', 'skor_tertinggi')
                ->click('@btn-filter')
                ->waitForText($lapTinggi->nomor_tiket)
                ->assertSeeIn('tbody tr:first-child', $lapTinggi->nomor_tiket)
                // 3. Buka detail laporan dan lihat skor + rincian pendukung
                ->click("@btn-detail-{$lapTinggi->id}")
                ->waitForLocation("/admin/verifikasi/{$lapTinggi->id}")
                ->assertVisible('@panel-skor-prioritas')
                ->assertSeeIn('@detail-skor-prioritas', $skorAwalTinggi)
                ->assertSee('Informasi pendukung keputusan');

            // 4. Ubah faktor pendukung (warga memberi upvote) lalu verifikasi skor terbarui
            app(UpvoteService::class)->upvote($lapTinggi->id, $data['warga2']);
            $skorBaruTinggi = number_format((float) $lapTinggi->fresh()->skor_prioritas, 2);
            $this->assertNotEquals($skorAwalTinggi, $skorBaruTinggi);

            $browser->press('@btn-hitung-skor')
                ->waitForText('berhasil diperbarui')
                ->assertSeeIn('@detail-skor-prioritas', $skorBaruTinggi)
                // 5. Admin menetapkan prioritas akhir 'rendah' meskipun skor tinggi -> tidak ditimpa skor
                ->select('@select-prioritas', 'rendah')
                ->type('catatan_verifikator', 'Keputusan resmi admin adalah Rendah.')
                ->click('@btn-setujui')
                ->acceptDialog()
                ->waitForText('berhasil disetujui')
                ->assertSee('Rendah');
        });
    }

    /**
     * Skenario 2: Halaman daftar dan detail Admin tetap berfungsi baik ketika status skor belum tersedia / data tidak lengkap.
     */
    public function test_admin_pages_work_when_score_unavailable_or_incomplete(): void
    {
        $data = $this->createSetupData();
        $lap = $data['laporanRendah'];

        // Simulasikan status data tidak lengkap pada database
        $lap->forceFill([
            'skor_prioritas' => null,
            'skor_prioritas_status' => 'data_tidak_lengkap',
            'skor_prioritas_rincian' => ['reason' => 'Bobot prioritas kategori infrastruktur tidak tersedia.'],
        ])->saveQuietly();

        $this->browse(function (Browser $browser) use ($data, $lap) {
            $browser->loginAs($data['admin'])
                ->visit(route('admin.verifikasi.index'))
                ->assertSee($lap->nomor_tiket)
                ->assertSeeIn("@skor-status-{$lap->id}", 'Data Faktor Tidak Lengkap')
                ->click("@btn-detail-{$lap->id}")
                ->waitForLocation("/admin/verifikasi/{$lap->id}")
                ->assertVisible('@panel-skor-prioritas')
                ->assertSeeIn('@detail-skor-status', 'Data Faktor Tidak Lengkap')
                ->assertSee('Bobot prioritas kategori infrastruktur tidak tersedia.');
        });
    }
}

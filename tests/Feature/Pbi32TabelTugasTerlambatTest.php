<?php

namespace Tests\Feature;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Pbi32TabelTugasTerlambatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pimpinan;

    private User $petugas;

    private User $warga;

    private Kecamatan $kecamatan;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategoriJalan;

    private KategoriInfrastruktur $kategoriDrainase;

    private SlaStandar $slaJalan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pimpinan = User::factory()->create(['role' => 'pimpinan', 'is_active' => true]);
        $this->petugas = User::factory()->create(['name' => 'Asep Petugas', 'role' => 'petugas', 'is_active' => true]);
        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $this->kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-32',
            'nama_kecamatan' => 'Coblong',
        ]);
        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $this->kecamatan->id,
            'kode_kelurahan' => 'BDG-32-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Kerusakan drainase',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $this->slaJalan = SlaStandar::create([
            'kategori_id' => $this->kategoriJalan->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 48,
            'updated_by' => $this->admin->id,
        ]);

        SlaStandar::create([
            'kategori_id' => $this->kategoriDrainase->id,
            'target_respon_jam' => 12,
            'target_selesai_jam' => 24,
            'updated_by' => $this->admin->id,
        ]);
    }

    private function createLaporan(
        Carbon $createdAt,
        string $status,
        KategoriInfrastruktur $kategori,
        string $judul,
        bool $withDisposisi = true,
        ?Carbon $selesaiAt = null
    ): LaporanKerusakan {
        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-32-'.fake()->unique()->numerify('#####'),
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => $judul,
            'deskripsi_kondisi' => 'Deskripsi uji PBI-32.',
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

        if ($withDisposisi) {
            $disposisi = DisposisiPenugasan::create([
                'nomor_surat_tugas' => 'SPT-32-'.fake()->unique()->numerify('#####'),
                'laporan_id' => $laporan->id,
                'admin_id' => $this->admin->id,
                'petugas_id' => $this->petugas->id,
                'tanggal_disposisi' => (clone $createdAt)->addHours(4),
                'tenggat_waktu' => (clone $createdAt)->addDays(2)->toDateString(),
                'catatan_instruksi' => 'Segera tangani.',
                'status_penugasan' => $status === 'selesai' ? 'selesai' : 'sedang_dikerjakan',
            ]);

            if ($status === 'selesai' && $selesaiAt !== null) {
                HasilPerbaikan::create([
                    'disposisi_id' => $disposisi->id,
                    'petugas_id' => $this->petugas->id,
                    'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
                    'catatan_perbaikan' => 'Selesai.',
                    'tanggal_selesai' => $selesaiAt,
                ]);
            }
        }

        return $laporan->fresh();
    }

    // =========================================================================
    // T-32.1: LAPORAN DIPROSES MELEWATI TARGET -> TAMPIL DENGAN KETERLAMBATAN BENAR
    // =========================================================================

    public function test_t32_1_laporan_diproses_melewati_target_tampil_dengan_keterlambatan_hari_dan_jam(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 12:00:00'));

        try {
            // Target Jalan = 48 jam. Dibuat 101 jam lalu -> terlambat 53 jam = 2 hari 5 jam
            $laporan = $this->createLaporan(
                now()->subHours(101),
                'diproses',
                $this->kategoriJalan,
                'Aspal Amblas Dago Atas'
            );

            $response = $this->actingAs($this->admin)->get(route('sla.index'));

            $response->assertOk();
            $response->assertSee('Tabel Tugas Terlambat');
            $response->assertSee($laporan->nomor_tiket);
            $response->assertSee('Aspal Amblas Dago Atas');
            $response->assertSee('Jalan Raya / Trotoar');
            $response->assertSee('Kec. Coblong / Kel. Dago');
            $response->assertSee('Asep Petugas');
            $response->assertSee('2 hari 5 jam');
            $response->assertSee(route('admin.verifikasi.show', $laporan->id));

            $tugasTerlambat = $response->viewData('tugasTerlambat');
            $this->assertSame(1, $tugasTerlambat->total());

            // Pimpinan juga melihat tabel terlambat (dengan tautan tracking.publik)
            $pimpinanResp = $this->actingAs($this->pimpinan)->get(route('pimpinan.sla.index'));
            $pimpinanResp->assertOk();
            $pimpinanResp->assertSee($laporan->nomor_tiket);
            $pimpinanResp->assertSee('2 hari 5 jam');
            $pimpinanResp->assertSee(route('tracking.publik', ['nomor_tiket' => $laporan->nomor_tiket]));
        } finally {
            Carbon::setTestNow();
        }
    }

    // =========================================================================
    // T-32.2 & T-32.3: BELUM MELEWATI TARGET & STATUS NON-DIPROSES TIDAK TAMPIL
    // =========================================================================

    public function test_t32_2_dan_t32_3_laporan_belum_terlambat_dan_status_selesai_ditolak_menunggu_tidak_tampil(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 12:00:00'));

        try {
            // T-32.2: Diproses baru 20 jam (target 48 jam) -> belum terlambat
            $belumTerlambat = $this->createLaporan(
                now()->subHours(20),
                'diproses',
                $this->kategoriJalan,
                'Lubang Kecil Masih Aman'
            );

            // T-32.3: Selesai meski melewati target -> tidak tampil
            $selesaiTerlambat = $this->createLaporan(
                now()->subHours(120),
                'selesai',
                $this->kategoriJalan,
                'Perbaikan Tuntas Terlambat',
                true,
                now()->subHours(10)
            );

            // KF-32.6: Menunggu Verifikasi & Ditolak meski lama -> tidak tampil
            $menunggu = $this->createLaporan(
                now()->subHours(150),
                'menunggu_verifikasi',
                $this->kategoriJalan,
                'Menunggu Verifikasi Lama',
                false
            );
            $ditolak = $this->createLaporan(
                now()->subHours(150),
                'ditolak',
                $this->kategoriJalan,
                'Laporan Ditolak Lama',
                false
            );

            $response = $this->actingAs($this->admin)->get(route('sla.index'));
            $response->assertOk();
            $response->assertSee('Tidak ada laporan terlambat');
            $response->assertDontSee($belumTerlambat->nomor_tiket);
            $response->assertDontSee($selesaiTerlambat->nomor_tiket);
            $response->assertDontSee($menunggu->nomor_tiket);
            $response->assertDontSee($ditolak->nomor_tiket);

            $this->assertSame(0, $response->viewData('tugasTerlambat')->total());
        } finally {
            Carbon::setTestNow();
        }
    }

    // =========================================================================
    // T-32.4: PAGINASI 10 PER HALAMAN & PENGURUTAN TERLAMA DI ATAS + SORTING
    // =========================================================================

    public function test_t32_4_paginasi_10_per_halaman_dan_pengurutan_keterlambatan_terlama_di_atas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 12:00:00'));

        try {
            // Buat 12 laporan terlambat pada kategori Jalan (target 48 jam)
            // Jam berlalu: 60, 70, ..., 170 jam -> keterlambatan: 12, 22, ..., 122 jam
            $items = [];
            for ($i = 1; $i <= 12; $i++) {
                $kat = $i === 1 ? $this->kategoriDrainase : $this->kategoriJalan;
                $items[$i] = $this->createLaporan(
                    now()->subHours(50 + ($i * 10)),
                    'diproses',
                    $kat,
                    "Tugas Terlambat #{$i}"
                );
            }

            // Halaman 1 (default sort: keterlambatan terlama di atas)
            $page1 = $this->actingAs($this->admin)->get(route('sla.index'));
            $page1->assertOk();
            $paginator1 = $page1->viewData('tugasTerlambat');
            $this->assertSame(12, $paginator1->total());
            $this->assertCount(10, $paginator1->items());

            // Item pertama pada halaman 1 harus keterlambatan terlama (#12: 170 - 48 = 122 jam)
            $firstRow = $paginator1->items()[0];
            $this->assertSame($items[12]->id, $firstRow->id);

            // Halaman 2 berisi sisa 2 data
            $page2 = $this->actingAs($this->admin)->get(route('sla.index', ['page' => 2]));
            $page2->assertOk();
            $this->assertCount(2, $page2->viewData('tugasTerlambat')->items());

            // Pengurutan berdasarkan kategori ascending (Jalan Raya / Trotoar sebelum Saluran Drainase)
            $sortKat = $this->actingAs($this->pimpinan)->get(route('sla.index', ['sort' => 'kategori', 'dir' => 'asc']));
            $sortKat->assertOk();
            $this->assertSame('Jalan Raya / Trotoar', $sortKat->viewData('tugasTerlambat')->items()[0]->nama_kategori);

            // Pengurutan berdasarkan tanggal laporan descending (paling baru dibuat di atas)
            $sortTanggal = $this->actingAs($this->pimpinan)->get(route('sla.index', ['sort' => 'tanggal_laporan', 'dir' => 'desc']));
            $sortTanggal->assertOk();
            $this->assertSame($items[1]->id, $sortTanggal->viewData('tugasTerlambat')->items()[0]->id);
        } finally {
            Carbon::setTestNow();
        }
    }

    // =========================================================================
    // T-32.5: TARGET DIUBAH SEHINGGA TIDAK TERLAMBAT -> HILANG DARI TABEL
    // =========================================================================

    public function test_t32_5_perubahan_target_selesai_menghilangkan_laporan_dari_tabel_terlambat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 12:00:00'));

        try {
            // Dibuat 60 jam lalu, target awal 48 jam -> terlambat 12 jam
            $laporan = $this->createLaporan(
                now()->subHours(60),
                'diproses',
                $this->kategoriJalan,
                'Perbaikan Jembatan Dago'
            );

            $before = $this->actingAs($this->admin)->get(route('sla.index'));
            $before->assertSee($laporan->nomor_tiket);
            $this->assertSame(1, $before->viewData('tugasTerlambat')->total());

            // Target penyelesaian dinaikkan menjadi 72 jam
            $this->slaJalan->update(['target_selesai_jam' => 72]);

            $after = $this->actingAs($this->admin)->get(route('sla.index'));
            $after->assertDontSee($laporan->nomor_tiket);
            $after->assertSee('Tidak ada laporan terlambat');
            $this->assertSame(0, $after->viewData('tugasTerlambat')->total());
        } finally {
            Carbon::setTestNow();
        }
    }

    // =========================================================================
    // T-32.6 & HAK AKSES WARGA/PETUGAS HTTP 403
    // =========================================================================

    public function test_t32_6_tidak_ada_laporan_terlambat_dan_penolakan_403_non_admin_pimpinan(): void
    {
        $response = $this->actingAs($this->pimpinan)->get(route('sla.index'));
        $response->assertOk();
        $response->assertSee('Tidak ada laporan terlambat');

        $this->actingAs($this->warga)->get(route('sla.index'))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('sla.index'))->assertForbidden();
    }
}


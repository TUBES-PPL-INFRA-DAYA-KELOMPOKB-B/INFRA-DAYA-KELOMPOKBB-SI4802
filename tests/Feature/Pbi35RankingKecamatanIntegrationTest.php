<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\DashboardSlaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integration Test (Laravel Database Testing) PBI-35: Tabel Ranking Kecamatan (IFD-36).
 * Memverifikasi relasi laporan_kerusakan -> kelurahan -> kecamatan, penjumlahan lintas kelurahan,
 * validitas relasi users & kategori_infrastruktur tanpa duplikasi, filter created_at pada LEFT JOIN,
 * serta jaminan READ-ONLY.
 */
class Pbi35RankingKecamatanIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private DashboardSlaService $service;

    private User $warga1;

    private User $warga2;

    private KategoriInfrastruktur $katJalan;

    private KategoriInfrastruktur $katDrainase;

    private Kecamatan $kecCoblong;

    private Kecamatan $kecGedebage;

    private Kecamatan $kecAntapani;

    private Kelurahan $kelDago;

    private Kelurahan $kelLebakGede;

    private Kelurahan $kelCisaranten;

    private Kelurahan $kelAntapaniKulon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(DashboardSlaService::class);

        $this->warga1 = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->warga2 = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $this->katJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Kerusakan jalan',
            'bobot_prioritas' => 3,
        ]);
        $this->katDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase',
            'deskripsi' => 'Kerusakan drainase',
            'bobot_prioritas' => 2,
        ]);

        $this->kecCoblong = Kecamatan::create(['kode_kecamatan' => '32.73.19', 'nama_kecamatan' => 'Coblong']);
        $this->kecGedebage = Kecamatan::create(['kode_kecamatan' => '32.73.20', 'nama_kecamatan' => 'Gedebage']);
        $this->kecAntapani = Kecamatan::create(['kode_kecamatan' => '32.73.02', 'nama_kecamatan' => 'Antapani']);

        // Dua kelurahan dalam 1 kecamatan (Coblong) untuk uji penjumlahan lintas kelurahan
        $this->kelDago = Kelurahan::create([
            'kecamatan_id' => $this->kecCoblong->id,
            'kode_kelurahan' => '32.73.19.1001',
            'nama_kelurahan' => 'Dago',
        ]);
        $this->kelLebakGede = Kelurahan::create([
            'kecamatan_id' => $this->kecCoblong->id,
            'kode_kelurahan' => '32.73.19.1002',
            'nama_kelurahan' => 'Lebak Gede',
        ]);

        $this->kelCisaranten = Kelurahan::create([
            'kecamatan_id' => $this->kecGedebage->id,
            'kode_kelurahan' => '32.73.20.1001',
            'nama_kelurahan' => 'Cisaranten Kidul',
        ]);
        $this->kelAntapaniKulon = Kelurahan::create([
            'kecamatan_id' => $this->kecAntapani->id,
            'kode_kelurahan' => '32.73.02.1001',
            'nama_kelurahan' => 'Antapani Kulon',
        ]);
    }

    private function seedLaporan(
        string $tiket,
        Kelurahan $kelurahan,
        User $warga,
        KategoriInfrastruktur $kategori,
        string $createdAt,
        string $updatedAt,
        string $status = 'menunggu_verifikasi'
    ): LaporanKerusakan {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => "Laporan {$tiket}",
            'deskripsi_kondisi' => 'Pengujian integrasi PBI-35.',
            'latitude' => -6.8850000,
            'longitude' => 107.6150000,
            'foto_bukti_sebelum' => 'laporan/sebelum/test.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
        ]);

        $lap->timestamps = false;
        $lap->created_at = Carbon::parse($createdAt, config('app.timezone'));
        $lap->updated_at = Carbon::parse($updatedAt, config('app.timezone'));
        $lap->save();

        return $lap->fresh();
    }

    public function test_relasi_multi_kelurahan_users_kategori_dijumlahkan_akurat_tanpa_duplikasi(): void
    {
        // 3 laporan di Coblong dari 2 kelurahan, 2 warga, 2 kategori, & berbagai status
        $lap1 = $this->seedLaporan('INFRA-INT-01', $this->kelDago, $this->warga1, $this->katJalan, '2026-11-01 08:00:00', '2026-11-01 08:00:00', 'menunggu_verifikasi');
        $this->seedLaporan('INFRA-INT-02', $this->kelLebakGede, $this->warga2, $this->katDrainase, '2026-11-02 09:00:00', '2026-11-02 09:00:00', 'ditolak');
        $this->seedLaporan('INFRA-INT-03', $this->kelLebakGede, $this->warga1, $this->katJalan, '2026-11-03 10:00:00', '2026-11-03 10:00:00', 'selesai');

        // 1 laporan di Gedebage
        $this->seedLaporan('INFRA-INT-04', $this->kelCisaranten, $this->warga2, $this->katDrainase, '2026-11-04 11:00:00', '2026-11-04 11:00:00', 'diproses');

        // Verifikasi relasi Eloquent 5 tabel valid
        $loaded = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan'])->findOrFail($lap1->id);
        $this->assertSame($this->warga1->id, $loaded->warga->id);
        $this->assertSame('Jalan', $loaded->kategori->nama_kategori);
        $this->assertSame('Dago', $loaded->kelurahan->nama_kelurahan);
        $this->assertSame('Coblong', $loaded->kelurahan->kecamatan->nama_kecamatan);

        $result = $this->service->getKecamatanRankingData();
        $items = collect($result['items'])->keyBy('nama_kecamatan');

        $this->assertSame(4, $result['total_laporan']);
        $this->assertSame(3, $result['total_kecamatan']);
        $this->assertSame(3, $items['Coblong']['jumlah_aduan']);
        $this->assertSame(1, $items['Gedebage']['jumlah_aduan']);
        $this->assertSame(0, $items['Antapani']['jumlah_aduan']);
    }

    public function test_filter_tanggal_menggunakan_created_at_pada_left_join_dan_menjaga_kecamatan_nol(): void
    {
        // created_at di Oktober 2026, tapi updated_at di November 2026 -> TIDAK boleh masuk filter November 2026
        $this->seedLaporan('INFRA-INT-10', $this->kelDago, $this->warga1, $this->katJalan, '2026-10-15 08:00:00', '2026-11-05 09:00:00');
        // created_at di November 2026 -> MASUK filter November 2026
        $this->seedLaporan('INFRA-INT-11', $this->kelCisaranten, $this->warga2, $this->katDrainase, '2026-11-05 23:59:59', '2026-11-05 23:59:59');

        $filtered = $this->service->getKecamatanRankingData('2026-11-01', '2026-11-05');
        $items = collect($filtered['items'])->keyBy('nama_kecamatan');

        $this->assertFalse($filtered['is_empty']);
        $this->assertSame(1, $filtered['total_laporan']);
        $this->assertSame(3, $filtered['total_kecamatan']);
        $this->assertCount(3, $filtered['items']);

        // Gedebage = 1 (#1), Antapani = 0 (#2, A-Z), Coblong = 0 (#3, A-Z karena laporan Okt di luar rentang)
        $this->assertSame(1, $items['Gedebage']['jumlah_aduan']);
        $this->assertSame(1, $items['Gedebage']['ranking']);
        $this->assertSame(0, $items['Antapani']['jumlah_aduan']);
        $this->assertSame(2, $items['Antapani']['ranking']);
        $this->assertSame(0, $items['Coblong']['jumlah_aduan']);
        $this->assertSame(3, $items['Coblong']['ranking']);
    }

    public function test_operasi_ranking_kecamatan_murni_read_only(): void
    {
        $lap = $this->seedLaporan('INFRA-INT-20', $this->kelDago, $this->warga1, $this->katJalan, '2026-11-01 08:00:00', '2026-11-01 09:00:00');
        $before = LaporanKerusakan::orderBy('id')->get()->toArray();

        $this->service->getKecamatanRankingData();
        $this->service->getKecamatanRankingData('2026-11-01', '2026-11-10');
        $this->service->getKecamatanRankingData('2025-01-01', '2025-01-31');

        $after = LaporanKerusakan::orderBy('id')->get()->toArray();

        $this->assertSame($before, $after);
        $this->assertDatabaseCount('laporan_kerusakan', 1);
        $this->assertSame($lap->updated_at->toDateTimeString(), $lap->fresh()->updated_at->toDateTimeString());
    }
}

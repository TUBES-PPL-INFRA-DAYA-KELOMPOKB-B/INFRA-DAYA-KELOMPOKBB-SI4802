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
 * Integration Test (Laravel Database Testing) PBI-34: Grafik Tren per Periode (IFD-35).
 * Memverifikasi integrasi tabel laporan_kerusakan, users, kategori_infrastruktur,
 * kelurahan, dan kecamatan serta akurasi agregasi berdasarkan created_at (READ-ONLY).
 */
class Pbi34GrafikTrenIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private Kecamatan $kecamatanCoblong;

    private Kecamatan $kecamatanGedebage;

    private Kelurahan $kelurahanDago;

    private Kelurahan $kelurahanCisaranten;

    private KategoriInfrastruktur $kategoriJalan;

    private KategoriInfrastruktur $kategoriDrainase;

    private DashboardSlaService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(DashboardSlaService::class);

        $this->warga = User::factory()->create([
            'name' => 'Warga Integrasi',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->kecamatanCoblong = Kecamatan::create([
            'kode_kecamatan' => '32.73.01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $this->kecamatanGedebage = Kecamatan::create([
            'kode_kecamatan' => '32.73.02',
            'nama_kecamatan' => 'Gedebage',
        ]);

        $this->kelurahanDago = Kelurahan::create([
            'kecamatan_id' => $this->kecamatanCoblong->id,
            'kode_kelurahan' => '32.73.01.1001',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kelurahanCisaranten = Kelurahan::create([
            'kecamatan_id' => $this->kecamatanGedebage->id,
            'kode_kelurahan' => '32.73.02.1001',
            'nama_kelurahan' => 'Cisaranten Kidul',
        ]);

        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Kerusakan jalan',
            'bobot_prioritas' => 3,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase',
            'deskripsi' => 'Kerusakan drainase',
            'bobot_prioritas' => 2,
        ]);
    }

    private function seedLaporan(
        string $tiket,
        string $createdAt,
        string $updatedAt,
        string $status = 'menunggu_verifikasi',
        ?Kelurahan $kelurahan = null,
        ?KategoriInfrastruktur $kategori = null
    ): LaporanKerusakan {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => ($kelurahan ?? $this->kelurahanDago)->id,
            'kategori_id' => ($kategori ?? $this->kategoriJalan)->id,
            'judul' => "Laporan {$tiket}",
            'deskripsi_kondisi' => 'Pengujian integrasi database PBI-34.',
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

    public function test_integrasi_relasi_lima_tabel_dan_penggunaan_created_at_bukan_updated_at(): void
    {
        $lap1 = $this->seedLaporan('INFRA-001', '2026-11-01 09:00:00', '2027-03-15 10:00:00', 'menunggu_verifikasi', $this->kelurahanDago, $this->kategoriJalan);
        $lap2 = $this->seedLaporan('INFRA-002', '2026-11-02 10:00:00', '2027-04-20 11:00:00', 'selesai', $this->kelurahanCisaranten, $this->kategoriDrainase);

        // Pastikan integrasi relasi 5 tabel valid
        $loaded = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan'])->findOrFail($lap1->id);
        $this->assertEquals($this->warga->id, $loaded->warga->id);
        $this->assertEquals('Jalan', $loaded->kategori->nama_kategori);
        $this->assertEquals('Dago', $loaded->kelurahan->nama_kelurahan);
        $this->assertEquals('Coblong', $loaded->kelurahan->kecamatan->nama_kecamatan);

        // Pastikan agregasi menggunakan created_at (2026-11), BUKAN updated_at (2027-03 / 2027-04)
        $tahunan = $this->service->getTrendChartData('tahunan');
        $this->assertEquals(['2026'], $tahunan['labels']);
        $this->assertEquals([2], $tahunan['masuk']);
        $this->assertNotContains('2027', $tahunan['labels']);

        // Pastikan laporan pada 2027 tidak ditemukan saat filter tahun 2027 (karena created_at di 2026)
        $kosong2027 = $this->service->getTrendChartData('tahunan', '2027-01-01', '2027-12-31');
        $this->assertTrue($kosong2027['is_empty']);
        $this->assertEquals(0, $kosong2027['total_laporan']);
    }

    public function test_agregasi_harian_mingguan_bulanan_dan_tahunan_akurat_tanpa_duplikasi(): void
    {
        // Data lintas tahun, lintas bulan, lintas minggu, lintas hari
        $this->seedLaporan('INFRA-2025-01', '2025-06-10 08:00:00', '2025-06-10 08:00:00', 'selesai');
        $this->seedLaporan('INFRA-001', '2026-11-01 08:00:00', '2026-11-01 08:00:00', 'menunggu_verifikasi');
        $this->seedLaporan('INFRA-002', '2026-11-02 09:00:00', '2026-11-02 09:00:00', 'diproses');
        $this->seedLaporan('INFRA-003', '2026-11-03 10:00:00', '2026-11-03 10:00:00', 'selesai');
        $this->seedLaporan('INFRA-004', '2026-11-05 11:00:00', '2026-11-05 11:00:00', 'selesai');
        $this->seedLaporan('INFRA-005', '2026-11-10 12:00:00', '2026-11-10 12:00:00', 'diproses'); // Minggu ke-2

        // 1. Harian dengan rentang 1-5 Nov 2026 (harus hanya 4, laporan 2025 & 10 Nov tidak ikut)
        $harian = $this->service->getTrendChartData('harian', '2026-11-01', '2026-11-05');
        $this->assertEquals(4, $harian['total_laporan']);
        $this->assertEquals(['1 November 2026', '2 November 2026', '3 November 2026', '4 November 2026', '5 November 2026'], $harian['labels']);
        $this->assertEquals([1, 1, 1, 0, 1], $harian['masuk']);
        $this->assertEquals([0, 0, 1, 0, 1], $harian['selesai']);

        // 2. Mingguan pada bulan Nov 2026 (Minggu ke-1 = 4, Minggu ke-2 = 1)
        $mingguan = $this->service->getTrendChartData('mingguan', '2026-11-01', '2026-11-30');
        $this->assertEquals(5, $mingguan['total_laporan']);
        $this->assertEquals(['Minggu ke-1 (November 2026)', 'Minggu ke-2 (November 2026)'], $mingguan['labels']);
        $this->assertEquals([4, 1], $mingguan['masuk']);

        // 3. Bulanan keseluruhan (Juni 2025 = 1, November 2026 = 5)
        $bulanan = $this->service->getTrendChartData('bulanan');
        $this->assertEquals(6, $bulanan['total_laporan']);
        $this->assertEquals(['Juni 2025', 'November 2026'], $bulanan['labels']);
        $this->assertEquals([1, 5], $bulanan['masuk']);

        // 4. Tahunan keseluruhan (2025 = 1, 2026 = 5)
        $tahunan = $this->service->getTrendChartData('tahunan');
        $this->assertEquals(6, $tahunan['total_laporan']);
        $this->assertEquals(['2025', '2026'], $tahunan['labels']);
        $this->assertEquals([1, 5], $tahunan['masuk']);
    }

    public function test_operasi_grafik_tren_bersifat_read_only_tidak_mengubah_atau_menghapus_data(): void
    {
        $lap1 = $this->seedLaporan('INFRA-001', '2026-11-01 08:00:00', '2026-11-01 09:00:00', 'menunggu_verifikasi');
        $lap2 = $this->seedLaporan('INFRA-002', '2026-11-02 08:00:00', '2026-11-02 09:00:00', 'diproses');

        $beforeSnapshot = LaporanKerusakan::orderBy('id')->get()->toArray();

        // Jalankan seluruh kombinasi pengambilan data
        $this->service->getTrendChartData('harian', '2026-11-01', '2026-11-05');
        $this->service->getTrendChartData('mingguan', '2026-11-01', '2026-11-30');
        $this->service->getTrendChartData('bulanan');
        $this->service->getTrendChartData('tahunan');

        $afterSnapshot = LaporanKerusakan::orderBy('id')->get()->toArray();

        $this->assertSame($beforeSnapshot, $afterSnapshot);
        $this->assertDatabaseCount('laporan_kerusakan', 2);
        $this->assertEquals($lap1->updated_at->toDateTimeString(), $lap1->fresh()->updated_at->toDateTimeString());
        $this->assertEquals($lap2->status, $lap2->fresh()->status);
    }
}

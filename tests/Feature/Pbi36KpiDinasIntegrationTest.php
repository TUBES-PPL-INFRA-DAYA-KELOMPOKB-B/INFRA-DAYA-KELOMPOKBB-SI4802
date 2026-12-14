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
 * Integration Test (Laravel Database Testing) PBI-36: Indikator KPI Dinas (IFD-37).
 * Memverifikasi integrasi 5 tabel, penghitungan status selesai, penggunaan created_at,
 * konsistensi distribusi kecamatan dengan PBI-35 tanpa duplikasi, dan sifat READ-ONLY.
 */
class Pbi36KpiDinasIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private DashboardSlaService $service;

    private User $warga;

    private KategoriInfrastruktur $katJalan;

    private KategoriInfrastruktur $katPju;

    private Kecamatan $kecCoblong;

    private Kecamatan $kecGedebage;

    private Kecamatan $kecSukajadi;

    private Kelurahan $kelDago;

    private Kelurahan $kelCisaranten;

    private Kelurahan $kelPasteur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(DashboardSlaService::class);
        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $this->katJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Jalan rusak',
            'bobot_prioritas' => 3,
        ]);
        $this->katPju = KategoriInfrastruktur::create([
            'nama_kategori' => 'PJU',
            'deskripsi' => 'Penerangan jalan umum',
            'bobot_prioritas' => 2,
        ]);

        $this->kecCoblong = Kecamatan::create(['kode_kecamatan' => '32.73.19', 'nama_kecamatan' => 'Coblong']);
        $this->kecGedebage = Kecamatan::create(['kode_kecamatan' => '32.73.20', 'nama_kecamatan' => 'Gedebage']);
        $this->kecSukajadi = Kecamatan::create(['kode_kecamatan' => '32.73.27', 'nama_kecamatan' => 'Sukajadi']);

        $this->kelDago = Kelurahan::create(['kecamatan_id' => $this->kecCoblong->id, 'kode_kelurahan' => '32.73.19.1001', 'nama_kelurahan' => 'Dago']);
        $this->kelCisaranten = Kelurahan::create(['kecamatan_id' => $this->kecGedebage->id, 'kode_kelurahan' => '32.73.20.1001', 'nama_kelurahan' => 'Cisaranten Kidul']);
        $this->kelPasteur = Kelurahan::create(['kecamatan_id' => $this->kecSukajadi->id, 'kode_kelurahan' => '32.73.27.1001', 'nama_kelurahan' => 'Pasteur']);
    }

    private function seedLaporan(
        string $tiket,
        Kelurahan $kelurahan,
        KategoriInfrastruktur $kategori,
        string $status,
        string $createdAt,
        string $updatedAt
    ): LaporanKerusakan {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => "Laporan {$tiket}",
            'deskripsi_kondisi' => 'Pengujian integrasi PBI-36.',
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

    public function test_integrasi_kpi_relasi_lima_tabel_dan_konsistensi_dengan_pbi35(): void
    {
        $lap1 = $this->seedLaporan('INFRA-KPI-01', $this->kelDago, $this->katJalan, 'menunggu_verifikasi', '2026-10-10 08:00:00', '2026-11-05 08:00:00');
        $this->seedLaporan('INFRA-KPI-02', $this->kelCisaranten, $this->katPju, 'diproses', '2026-11-02 09:00:00', '2026-11-02 09:00:00');
        $this->seedLaporan('INFRA-KPI-03', $this->kelPasteur, $this->katPju, 'selesai', '2026-11-03 10:00:00', '2026-11-03 10:00:00');
        $this->seedLaporan('INFRA-KPI-04', $this->kelDago, $this->katJalan, 'selesai', '2026-11-04 11:00:00', '2026-11-04 11:00:00');

        // Verifikasi relasi 5 tabel valid
        $loaded = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan'])->findOrFail($lap1->id);
        $this->assertSame($this->warga->id, $loaded->warga->id);
        $this->assertSame('Jalan', $loaded->kategori->nama_kategori);
        $this->assertSame('Coblong', $loaded->kelurahan->kecamatan->nama_kecamatan);

        // Bandingkan hasil KPI PBI-36 dengan PBI-35 (harus 100% konsisten)
        $kpi = $this->service->getKpiDinasData();
        $ranking = $this->service->getKecamatanRankingData();

        $this->assertSame(4, $kpi['jumlah_masuk']);
        $this->assertSame(2, $kpi['jumlah_selesai']);
        $this->assertSame(50.0, $kpi['persentase_penyelesaian']);
        $this->assertSame($ranking['items'], $kpi['distribusi_kecamatan']['items']);
        $this->assertSame($kpi['jumlah_masuk'], $kpi['distribusi_kecamatan']['total_distribusi']);
    }

    public function test_filter_periode_menggunakan_created_at_bukan_updated_at(): void
    {
        // created_at di Oktober, updated_at di November -> tidak ikut filter November
        $this->seedLaporan('INFRA-KPI-10', $this->kelDago, $this->katJalan, 'selesai', '2026-10-10 08:00:00', '2026-11-04 12:00:00');
        // created_at di November -> ikut filter November
        $this->seedLaporan('INFRA-KPI-11', $this->kelCisaranten, $this->katPju, 'diproses', '2026-11-02 09:00:00', '2026-11-02 09:00:00');

        $filtered = $this->service->getKpiDinasData('2026-11-01', '2026-11-10');

        $this->assertSame(1, $filtered['jumlah_masuk']);
        $this->assertSame(0, $filtered['jumlah_selesai']);
        $this->assertSame(0.0, $filtered['persentase_penyelesaian']);
        $this->assertSame(1, $filtered['distribusi_kecamatan']['total_distribusi']);
    }

    public function test_operasi_kpi_dinas_murni_read_only(): void
    {
        $lap = $this->seedLaporan('INFRA-KPI-20', $this->kelDago, $this->katJalan, 'selesai', '2026-11-01 08:00:00', '2026-11-01 09:00:00');
        $before = LaporanKerusakan::orderBy('id')->get()->toArray();

        $this->service->getKpiDinasData();
        $this->service->getKpiDinasData('2026-11-01', '2026-11-10');
        $this->service->getKpiDinasData('2025-01-01', '2025-01-31');

        $after = LaporanKerusakan::orderBy('id')->get()->toArray();

        $this->assertSame($before, $after);
        $this->assertDatabaseCount('laporan_kerusakan', 1);
        $this->assertSame($lap->updated_at->toDateTimeString(), $lap->fresh()->updated_at->toDateTimeString());
    }
}

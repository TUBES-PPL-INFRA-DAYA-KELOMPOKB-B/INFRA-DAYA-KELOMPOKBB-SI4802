<?php

namespace Tests\Feature;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Services\TimelineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PBI25_LinimasaStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;
    private User $wargaLain;
    private User $admin;
    private User $petugas;
    private Kelurahan $kelurahan;
    private KategoriInfrastruktur $kategori;

    private LaporanKerusakan $l1;
    private LaporanKerusakan $l2;
    private LaporanKerusakan $l3;
    private LaporanKerusakan $l4;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warga = User::factory()->create(['role' => 'warga', 'name' => 'Warga Pelapor L1-L4', 'is_active' => true]);
        $this->wargaLain = User::factory()->create(['role' => 'warga', 'name' => 'Warga Lain', 'is_active' => true]);
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin DSDABM', 'is_active' => true]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'name' => 'Asep Sunandar', 'is_active' => true]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => '327301', 'nama_kecamatan' => 'Coblong']);
        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273011001',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan dan trotoar',
            'bobot_prioritas' => 3,
        ]);

        // L1: Laporan berstatus Menunggu Verifikasi
        $this->l1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI25-L1',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Jalan Berlubang L1',
            'deskripsi_kondisi' => 'Lubang jalan cukup dalam di Dago.',
            'latitude' => -6.88500000,
            'longitude' => 107.61300000,
            'foto_bukti_sebelum' => 'laporan/l1_sebelum.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
            'created_at' => now()->subHours(5),
        ]);

        // L2: Laporan berstatus Diproses (sudah memiliki disposisi petugas)
        $this->l2 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI25-L2',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Drainase Tersumbat L2',
            'deskripsi_kondisi' => 'Air meluap saat hujan deras.',
            'latitude' => -6.88600000,
            'longitude' => 107.61400000,
            'foto_bukti_sebelum' => 'laporan/l2_sebelum.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
            'created_at' => now()->subDays(2),
        ]);

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DSDABM/PBI25/002',
            'laporan_id' => $this->l2->id,
            'admin_id' => $this->admin->id,
            'petugas_id' => $this->petugas->id,
            'tanggal_disposisi' => now()->subDay()->setTime(10, 30),
            'tenggat_waktu' => now()->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Segera keruk sedimen di saluran utama.',
            'status_penugasan' => 'ditugaskan',
        ]);

        // L3: Laporan berstatus Selesai (memiliki disposisi dan hasil perbaikan)
        $this->l3 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI25-L3',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Trotoar Amblas L3',
            'deskripsi_kondisi' => 'Paving trotoar amblas sepanjang 2 meter.',
            'latitude' => -6.88700000,
            'longitude' => 107.61500000,
            'foto_bukti_sebelum' => 'laporan/l3_sebelum.jpg',
            'foto_bukti_sesudah' => 'laporan/l3_sesudah.jpg',
            'catatan_perbaikan' => 'Paving telah dipasang ulang dan dirapikan.',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => now()->subHours(2)->setTime(14, 45),
            'created_at' => now()->subDays(3),
        ]);

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DSDABM/PBI25/003',
            'laporan_id' => $this->l3->id,
            'admin_id' => $this->admin->id,
            'petugas_id' => $this->petugas->id,
            'tanggal_disposisi' => now()->subDays(2)->setTime(9, 15),
            'tenggat_waktu' => now()->toDateString(),
            'catatan_instruksi' => 'Perbaiki paving yang amblas.',
            'foto_bukti_sesudah' => 'laporan/l3_sesudah.jpg',
            'catatan_perbaikan' => 'Paving telah dipasang ulang dan dirapikan.',
            'tanggal_selesai' => now()->toDateString(),
            'status_penugasan' => 'selesai',
        ]);

        // L4: Laporan berstatus Ditolak dengan alasan spesifik
        $this->l4 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI25-L4',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Laporan Luar Wilayah L4',
            'deskripsi_kondisi' => 'Kerusakan jalan di perbatasan.',
            'latitude' => -6.88800000,
            'longitude' => 107.61600000,
            'foto_bukti_sebelum' => 'laporan/l4_sebelum.jpg',
            'status' => 'ditolak',
            'prioritas' => 'rendah',
            'alasan_penolakan' => 'Lokasi berada di luar wilayah Kota Bandung',
            'created_at' => now()->subDays(1),
        ]);

        RiwayatStatus::create([
            'laporan_id' => $this->l4->id,
            'user_id' => $this->admin->id,
            'status' => 'ditolak',
            'keterangan' => 'Lokasi berada di luar wilayah Kota Bandung',
            'created_at' => now()->subHours(6),
        ]);
    }

    public function test_feature_detail_laporan_status_menunggu_verifikasi_l1(): void
    {
        $response = $this->actingAs($this->warga)->get(route('warga.laporan.show', $this->l1->id));

        $response->assertOk()
            ->assertSee('Linimasa Status Penanganan')
            ->assertSee('Laporan Diajukan / Menunggu Verifikasi')
            ->assertSee('Diverifikasi dan Diproses Petugas')
            ->assertSee('Selesai Diperbaiki')
            ->assertSee($this->l1->created_at->translatedFormat('d M Y, H:i') . ' WIB')
            ->assertSee('Belum tercapai');
    }

    public function test_feature_detail_laporan_status_diproses_l2(): void
    {
        $response = $this->actingAs($this->warga)->get(route('warga.laporan.show', $this->l2->id));

        $response->assertOk()
            ->assertSee('Diverifikasi dan Diproses Petugas')
            ->assertSee('Asep Sunandar')
            ->assertSee('Segera keruk sedimen di saluran utama.')
            ->assertSee('SPT/DSDABM/PBI25/002')
            ->assertSee($this->l2->disposisi->tanggal_disposisi->translatedFormat('d M Y, H:i') . ' WIB');
    }

    public function test_feature_detail_laporan_status_selesai_l3(): void
    {
        $response = $this->actingAs($this->warga)->get(route('warga.laporan.show', $this->l3->id));

        $response->assertOk()
            ->assertSee('Selesai Diperbaiki')
            ->assertSee('Paving telah dipasang ulang dan dirapikan.')
            ->assertSee('laporan/l3_sesudah.jpg')
            ->assertSee('Lihat Bukti Penyelesaian')
            ->assertSee($this->l3->selesai_at->translatedFormat('d M Y, H:i') . ' WIB');
    }

    public function test_feature_detail_laporan_status_ditolak_l4(): void
    {
        $response = $this->actingAs($this->warga)->get(route('warga.laporan.show', $this->l4->id));

        $response->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Tidak Dilalui')
            ->assertSee('Lokasi berada di luar wilayah Kota Bandung');
    }

    public function test_feature_admin_dapat_melihat_linimasa_pada_halaman_detail_verifikasi(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verifikasi.show', $this->l2->id));

        $response->assertOk()
            ->assertSee('Linimasa Status Penanganan')
            ->assertSee('Asep Sunandar')
            ->assertSee('Segera keruk sedimen di saluran utama.');
    }

    public function test_feature_laporan_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->actingAs($this->warga)
            ->get('/warga/laporan/999999')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->get('/admin/verifikasi/999999')
            ->assertNotFound();
    }

    public function test_feature_otorisasi_warga_lain_ditolak_403(): void
    {
        $this->actingAs($this->wargaLain)
            ->get(route('warga.laporan.show', $this->l1->id))
            ->assertForbidden();
    }

    public function test_feature_perubahan_status_tercermin_setelah_reload(): void
    {
        // Awalnya L1 berstatus menunggu_verifikasi
        $this->actingAs($this->warga)
            ->get(route('warga.laporan.show', $this->l1->id))
            ->assertOk()
            ->assertDontSee('Instruksi Admin:');

        // Admin menyetujui & menerbitkan disposisi
        $this->l1->update(['status' => 'diproses', 'prioritas' => 'tinggi']);
        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DSDABM/PBI25/001-RELOAD',
            'laporan_id' => $this->l1->id,
            'admin_id' => $this->admin->id,
            'petugas_id' => $this->petugas->id,
            'tanggal_disposisi' => now()->setTime(11, 20),
            'tenggat_waktu' => now()->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Instruksi baru setelah reload.',
            'status_penugasan' => 'ditugaskan',
        ]);

        // Reload halaman detail laporan: perubahan langsung tercermin
        $this->actingAs($this->warga)
            ->get(route('warga.laporan.show', $this->l1->id))
            ->assertOk()
            ->assertSee('Instruksi baru setelah reload.')
            ->assertSee('Asep Sunandar');
    }

    public function test_integration_timeline_service_menggabungkan_data_dan_menangani_relasi_kosong(): void
    {
        $service = app(TimelineService::class);

        // Integrasi lengkap L3
        $timelineL3 = $service->buildTimeline($this->l3);
        $this->assertEquals('selesai', $timelineL3['status']);
        $this->assertCount(3, $timelineL3['steps']);
        $this->assertEquals('completed', $timelineL3['steps'][0]['state']);
        $this->assertEquals('completed', $timelineL3['steps'][1]['state']);
        $this->assertEquals('completed', $timelineL3['steps'][2]['state']);
        $this->assertEquals('Asep Sunandar', $timelineL3['steps'][1]['meta']['petugas_name']);
        $this->assertEquals('Paving telah dipasang ulang dan dirapikan.', $timelineL3['steps'][2]['meta']['catatan_perbaikan']);
        $this->assertTrue($timelineL3['proof']['available']);

        // Integrasi L4 (ditolak): tahap 2 wajib skipped, bukan completed
        $timelineL4 = $service->buildTimeline($this->l4);
        $this->assertEquals('completed', $timelineL4['steps'][0]['state']);
        $this->assertEquals('skipped', $timelineL4['steps'][1]['state']);
        $this->assertEquals('rejected', $timelineL4['steps'][2]['state']);
        $this->assertNull($timelineL4['steps'][1]['timestamp']);
        $this->assertEquals('Lokasi berada di luar wilayah Kota Bandung', $timelineL4['steps'][2]['meta']['alasan_penolakan']);

        // Edge case: status selesai tetapi tanpa relasi disposisi dan tanpa foto/catatan
        $laporanTanpaRelasi = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI25-EDGE',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Uji Relasi Kosong',
            'deskripsi_kondisi' => 'Pengujian fallback aman.',
            'latitude' => -6.89000000,
            'longitude' => 107.61000000,
            'foto_bukti_sebelum' => 'laporan/edge_sebelum.jpg',
            'status' => 'selesai',
            'prioritas' => 'rendah',
        ]);

        $timelineEdge = $service->buildTimeline($laporanTanpaRelasi);
        $this->assertEquals('completed', $timelineEdge['steps'][2]['state']);
        $this->assertNull($timelineEdge['steps'][2]['timestamp']);
        $this->assertFalse($timelineEdge['steps'][2]['meta']['has_proof']);
    }
}

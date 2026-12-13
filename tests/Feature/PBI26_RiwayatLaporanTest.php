<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\LaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PBI26_RiwayatLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $w1;
    private User $w2;
    private User $w3;
    private Kelurahan $kelurahan;
    private KategoriInfrastruktur $kategori;

    private LaporanKerusakan $lp01;
    private LaporanKerusakan $lp02;
    private LaporanKerusakan $lp03;

    protected function setUp(): void
    {
        parent::setUp();

        $this->w1 = User::factory()->create(['role' => 'warga', 'name' => 'Warga W1', 'is_active' => true]);
        $this->w2 = User::factory()->create(['role' => 'warga', 'name' => 'Warga W2', 'is_active' => true]);
        $this->w3 = User::factory()->create(['role' => 'warga', 'name' => 'Warga W3 Kosong', 'is_active' => true]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => '327302', 'nama_kecamatan' => 'Andir']);
        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273021001',
            'nama_kelurahan' => 'Campaka',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Drainase perkotaan',
            'bobot_prioritas' => 2,
        ]);

        // LP-01 (W1, Diproses, lebih lama)
        $this->lp01 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI26-LP01',
            'warga_id' => $this->w1->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Drainase Tersumbat LP-01',
            'deskripsi_kondisi' => 'Air meluap ke jalan.',
            'latitude' => -6.9100,
            'longitude' => 107.5900,
            'foto_bukti_sebelum' => 'laporan/lp01.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
            'created_at' => now()->subDays(2),
        ]);

        // LP-02 (W1, Selesai, lebih baru)
        $this->lp02 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI26-LP02',
            'warga_id' => $this->w1->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Gorong-gorong Jebol LP-02',
            'deskripsi_kondisi' => 'Penutup gorong-gorong pecah.',
            'latitude' => -6.9110,
            'longitude' => 107.5910,
            'foto_bukti_sebelum' => 'laporan/lp02.jpg',
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'selesai_at' => now()->subHours(3),
            'created_at' => now()->subDay(),
        ]);

        // LP-03 (W2, Menunggu Verifikasi)
        $this->lp03 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-PBI26-LP03',
            'warga_id' => $this->w2->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Saluran Mampet Milik W2 LP-03',
            'deskripsi_kondisi' => 'Laporan pribadi milik W2.',
            'latitude' => -6.9120,
            'longitude' => 107.5920,
            'foto_bukti_sebelum' => 'laporan/lp03.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'rendah',
            'created_at' => now(),
        ]);
    }

    public function test_ac05_01_pengguna_belum_login_diarahkan_ke_login(): void
    {
        $this->get(route('warga.laporan.saya'))
            ->assertRedirect(route('login'));
    }

    public function test_ac05_02_isolasi_laporan_w1_urutan_terbaru_dan_abaikan_parameter_user(): void
    {
        $response = $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['warga_id' => $this->w2->id, 'user_id' => $this->w2->id]));

        $response->assertOk()
            ->assertSee('Riwayat Laporan Saya')
            ->assertSee($this->lp01->nomor_tiket)
            ->assertSee($this->lp02->nomor_tiket)
            ->assertDontSee($this->lp03->nomor_tiket)
            ->assertDontSee($this->lp03->judul)
            ->assertSeeInOrder([$this->lp02->nomor_tiket, $this->lp01->nomor_tiket]);
    }

    public function test_ac05_03_informasi_minimal_item_riwayat_tampil_lengkap(): void
    {
        $response = $this->actingAs($this->w1)->get(route('warga.laporan.saya'));

        $response->assertOk()
            ->assertSee($this->lp02->nomor_tiket)
            ->assertSee($this->lp02->judul)
            ->assertSee('Saluran Drainase')
            ->assertSee('Kel. Campaka, Kec. Andir')
            ->assertSee($this->lp02->created_at->translatedFormat('d M Y, H:i'))
            ->assertSee('Selesai')
            ->assertSee('Diproses');
    }

    public function test_ac05_04_filter_status_dan_pengosongan_filter(): void
    {
        // Filter Selesai -> hanya LP-02
        $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee($this->lp02->nomor_tiket)
            ->assertDontSee($this->lp01->nomor_tiket);

        // Filter Diproses -> hanya LP-01
        $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['status' => 'diproses']))
            ->assertOk()
            ->assertSee($this->lp01->nomor_tiket)
            ->assertDontSee($this->lp02->nomor_tiket);

        // Kosongkan filter (?status=) -> kembalikan seluruh riwayat W1
        $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['status' => '']))
            ->assertOk()
            ->assertSee($this->lp01->nomor_tiket)
            ->assertSee($this->lp02->nomor_tiket);
    }

    public function test_pagination_mempertahankan_filter_status(): void
    {
        // Tambah 11 laporan diproses untuk W1 agar pagination > 1 halaman (perPage = 10)
        for ($i = 1; $i <= 11; $i++) {
            LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-PBI26-PAGE-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'warga_id' => $this->w1->id,
                'kelurahan_id' => $this->kelurahan->id,
                'kategori_id' => $this->kategori->id,
                'judul' => "Laporan Paginasi {$i}",
                'deskripsi_kondisi' => 'Pengujian pagination.',
                'latitude' => -6.9100,
                'longitude' => 107.5900,
                'foto_bukti_sebelum' => 'laporan/page.jpg',
                'status' => 'diproses',
                'prioritas' => 'sedang',
                'created_at' => now()->subMinutes($i),
            ]);
        }

        // Halaman 1 dengan filter diproses harus menyertakan link page=2&status=diproses (withQueryString)
        $responsePage1 = $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['status' => 'diproses']));

        $responsePage1->assertOk()
            ->assertSee('status=diproses')
            ->assertDontSee($this->lp02->nomor_tiket);

        // Halaman 2 tetap membawa filter diproses dan menampilkan LP-01 (paling lama)
        $responsePage2 = $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['status' => 'diproses', 'page' => 2]));

        $responsePage2->assertOk()
            ->assertSee($this->lp01->nomor_tiket)
            ->assertDontSee($this->lp02->nomor_tiket);
    }

    public function test_empty_state_w3_dan_empty_state_filter(): void
    {
        // W3 belum punya laporan sama sekali
        $this->actingAs($this->w3)
            ->get(route('warga.laporan.saya'))
            ->assertOk()
            ->assertSee('Anda belum memiliki riwayat laporan')
            ->assertSee('Buat Laporan Baru');

        // W1 punya laporan, tetapi filter Ditolak menghasilkan 0 data
        $this->actingAs($this->w1)
            ->get(route('warga.laporan.saya', ['status' => 'ditolak']))
            ->assertOk()
            ->assertSee('Tidak ada laporan berstatus Ditolak')
            ->assertSee('Tampilkan Semua Laporan');
    }

    public function test_ac05_05_w1_dilarang_membuka_detail_laporan_milik_w2_403(): void
    {
        $this->actingAs($this->w1)
            ->get(route('warga.laporan.show', $this->lp03->id))
            ->assertForbidden();
    }

    public function test_integration_eager_loading_kategori_dan_wilayah_pada_riwayat(): void
    {
        $service = app(LaporanService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $paginator = $service->getPaginatedLaporanWarga($this->w1->id);
        $items = $paginator->items();

        $queriesBeforeAccess = count(DB::getQueryLog());

        foreach ($items as $item) {
            $this->assertTrue($item->relationLoaded('kategori'));
            $this->assertTrue($item->relationLoaded('kelurahan'));
            $this->assertTrue($item->kelurahan->relationLoaded('kecamatan'));
            $this->assertEquals('Saluran Drainase', $item->kategori->nama_kategori);
            $this->assertEquals('Campaka', $item->kelurahan->nama_kelurahan);
            $this->assertEquals('Andir', $item->kelurahan->kecamatan->nama_kecamatan);
        }

        // Tidak ada query tambahan (N+1) saat mengakses relasi kategori & wilayah
        $this->assertCount($queriesBeforeAccess, DB::getQueryLog());
        DB::disableQueryLog();
    }
}

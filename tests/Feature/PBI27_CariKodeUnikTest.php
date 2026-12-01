<?php

namespace Tests\Feature;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\LaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PBI27_CariKodeUnikTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;
    private User $admin;
    private User $petugas;
    private Kelurahan $kelurahan;
    private KategoriInfrastruktur $kategori;
    private LaporanKerusakan $t1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warga = User::factory()->create([
            'role' => 'warga',
            'name' => 'Pelapor Rahasia PBI27',
            'email' => 'warga.rahasia.pbi27@gmail.com',
            'phone' => '081298765432',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'name' => 'Cecep Supriatna', 'is_active' => true]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => '327303', 'nama_kecamatan' => 'Antapani']);
        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273031001',
            'nama_kelurahan' => 'Antapani Kidul',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'bobot_prioritas' => 3,
        ]);

        // Data Uji T1 sesuai Bagian 7 dokumen
        $this->t1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-2026-0001',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Jalan Amblas Antapani T1',
            'deskripsi_kondisi' => 'Aspal jalan amblas di depan komplek.',
            'latitude' => -6.9175,
            'longitude' => 107.6575,
            'foto_bukti_sebelum' => 'laporan/t1_sebelum.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DSDABM/2026/T1',
            'laporan_id' => $this->t1->id,
            'admin_id' => $this->admin->id,
            'petugas_id' => $this->petugas->id,
            'tanggal_disposisi' => now()->subHour(),
            'tenggat_waktu' => now()->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Segera lakukan penambalan jalan.',
            'status_penugasan' => 'ditugaskan',
        ]);
    }

    public function test_ac06_02_pencarian_exact_match_menampilkan_ringkasan_dan_linimasa_pbi25(): void
    {
        $response = $this->get(route('tracking.publik', ['nomor_tiket' => 'INFRA-2026-0001']));

        $response->assertOk()
            ->assertSee('INFRA-2026-0001')
            ->assertSee('Jalan Amblas Antapani T1')
            ->assertSee('Jalan Raya / Trotoar')
            ->assertSee('Antapani')
            ->assertSee('Antapani Kidul')
            ->assertSee('Linimasa Status Penanganan')
            ->assertSee('Cecep Supriatna');

        // Pencarian sebagian kode tidak boleh cocok (harus exact match)
        $this->get(route('tracking.publik', ['nomor_tiket' => 'INFRA-2026']))
            ->assertOk()
            ->assertDontSee('Jalan Amblas Antapani T1')
            ->assertSee('Laporan dengan kode unik tersebut tidak ditemukan.');
    }

    public function test_ac06_03_pencarian_case_insensitive_dan_trim_spasi(): void
    {
        $response = $this->get(route('tracking.publik', ['nomor_tiket' => '   infra-2026-0001   ']));

        $response->assertOk()
            ->assertSee('INFRA-2026-0001')
            ->assertSee('Jalan Amblas Antapani T1')
            ->assertSee('Linimasa Status Penanganan');
    }

    public function test_ac06_04_kode_tidak_terdaftar_menampilkan_pesan_informatif_tanpa_500(): void
    {
        $response = $this->get(route('tracking.publik', ['nomor_tiket' => 'INFRA-9999-XXXX']));

        $response->assertOk()
            ->assertSee('Tiket Tidak Ditemukan')
            ->assertSee('Laporan dengan kode unik tersebut tidak ditemukan. Periksa kembali nomor tiket Anda');
    }

    public function test_ac06_05_input_kosong_atau_spasi_ditolak_sebelum_query(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $responseEmpty = $this->get('/lacak-tiket?nomor_tiket=');
        $responseSpaces = $this->get('/lacak-tiket?nomor_tiket=' . urlencode('     '));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $responseEmpty->assertOk()
            ->assertSee('Kode unik / nomor tiket wajib diisi.');

        $responseSpaces->assertOk()
            ->assertSee('Kode unik / nomor tiket wajib diisi.');

        // Pastikan tidak ada query ke tabel laporan_kerusakan saat input kosong/spasi
        $laporanQueries = array_filter($queries, fn ($q) => str_contains($q['query'], 'laporan_kerusakan'));
        $this->assertCount(0, $laporanQueries);
    }

    public function test_ac06_06_penyamaran_identitas_sensitif_pelapor_pada_akses_publik_dan_api(): void
    {
        $response = $this->get(route('tracking.publik', ['nomor_tiket' => 'INFRA-2026-0001']));

        $response->assertOk()
            ->assertDontSee('warga.rahasia.pbi27@gmail.com')
            ->assertDontSee('081298765432')
            ->assertDontSee('Pelapor Rahasia PBI27');

        // Cek juga API peta publik tidak membocorkan email/telepon pelapor
        $apiResponse = $this->get(route('api.peta.markers'));
        $apiResponse->assertOk()
            ->assertDontSee('warga.rahasia.pbi27@gmail.com')
            ->assertDontSee('081298765432');
    }

    public function test_keamanan_sqli_dan_xss_ditangani_aman(): void
    {
        $sqliPayload = "' OR 1=1 --";
        $xssPayload = '<script>alert(1)</script>';

        $this->get('/lacak-tiket?nomor_tiket=' . urlencode($sqliPayload))
            ->assertOk()
            ->assertDontSee('Jalan Amblas Antapani T1')
            ->assertSee('Laporan dengan kode unik tersebut tidak ditemukan.');

        $this->get('/lacak-tiket?nomor_tiket=' . urlencode($xssPayload))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_integration_pembuatan_kode_unik_otomatis_unik_dan_relasi_linimasa(): void
    {
        Storage::fake('public');
        $service = app(LaporanService::class);

        $data = [
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Uji Integrasi Kode Unik 1',
            'deskripsi_kondisi' => 'Deskripsi uji integrasi.',
            'latitude' => -6.91,
            'longitude' => 107.65,
        ];

        $laporan1 = $service->createLaporan($this->warga->id, $data, UploadedFile::fake()->image('foto1.jpg'));
        $laporan2 = $service->createLaporan($this->warga->id, $data, UploadedFile::fake()->image('foto2.jpg'));

        $todayPrefix = 'INFRA-' . now()->format('Ymd') . '-';
        $this->assertStringStartsWith($todayPrefix, $laporan1->nomor_tiket);
        $this->assertStringStartsWith($todayPrefix, $laporan2->nomor_tiket);
        $this->assertNotEquals($laporan1->nomor_tiket, $laporan2->nomor_tiket);
        $this->assertMatchesRegularExpression('/^INFRA-\d{8}-\d{4}$/', $laporan1->nomor_tiket);
    }
}

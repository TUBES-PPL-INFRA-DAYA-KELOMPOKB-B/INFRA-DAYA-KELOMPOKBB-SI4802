<?php

namespace Tests\Browser;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Laravel Dusk PBI-27: Cari Laporan via Kode Unik
 * Mencakup TC06-01 s/d TC06-05 serta skenario TS06-01 dan TS06-02.
 */
class PBI27_CariKodeUnikDuskTest extends DuskTestCase
{
    private array $createdUserIds = [];
    private array $createdLaporanIds = [];
    private ?Kecamatan $kecamatan = null;
    private ?Kelurahan $kelurahan = null;
    private ?KategoriInfrastruktur $kategori = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => '327397',
            'nama_kecamatan' => 'Antapani Test',
        ]);

        $this->kelurahan = Kelurahan::where('kecamatan_id', $this->kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $this->kecamatan->id,
            'kode_kelurahan' => '32739701',
            'nama_kelurahan' => 'Antapani Test',
        ]);

        $this->kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Jalan kota',
            'bobot_prioritas' => 3,
        ]);
    }

    protected function tearDown(): void
    {
        if (! empty($this->createdLaporanIds)) {
            LaporanKerusakan::whereIn('id', $this->createdLaporanIds)->delete();
        }
        if (! empty($this->createdUserIds)) {
            User::whereIn('id', $this->createdUserIds)->delete();
        }

        parent::tearDown();
    }

    private function createT1(): array
    {
        $suffix = uniqid();
        $warga = User::factory()->create([
            'name' => "Pelapor Rahasia Dusk {$suffix}",
            'email' => "rahasia.dusk.{$suffix}@gmail.com",
            'phone' => '081234567890',
            'role' => 'warga',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'name' => "Admin Dusk {$suffix}",
            'email' => "admin.dusk.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'name' => "Petugas Dusk {$suffix}",
            'email' => "petugas.dusk.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $this->createdUserIds = array_merge($this->createdUserIds, [$warga->id, $admin->id, $petugas->id]);

        $kode = 'INFRA-2026-' . strtoupper(substr($suffix, -4));
        $t1 = LaporanKerusakan::create([
            'nomor_tiket' => $kode,
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => "Laporan T1 Dusk {$suffix}",
            'deskripsi_kondisi' => 'Pengujian cari kode unik Dusk.',
            'latitude' => -6.9175,
            'longitude' => 107.6575,
            'foto_bukti_sebelum' => 'laporan/t1_dusk.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);
        $this->createdLaporanIds[] = $t1->id;

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DUSK/T1/' . strtoupper($suffix),
            'laporan_id' => $t1->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Tangani segera.',
            'status_penugasan' => 'ditugaskan',
        ]);

        return compact('warga', 'petugas', 't1');
    }

    /**
     * TC06-01 & TS06-01: Cari kode unik valid T1 -> menampilkan detail, status, linimasa, dan menyamarkan data sensitif.
     */
    public function test_tc06_01_cari_kode_unik_valid(): void
    {
        $data = $this->createT1();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->logout()
                ->visit(route('tracking.publik'))
                ->type('@input-lacak-tiket', $data['t1']->nomor_tiket)
                ->click('@btn-submit-lacak')
                ->waitFor('@timeline-status-card')
                ->assertSee($data['t1']->nomor_tiket)
                ->assertSee($data['t1']->judul)
                ->assertSee('Linimasa Status Penanganan')
                ->assertDontSee($data['warga']->email)
                ->assertDontSee($data['warga']->phone);
        });
    }

    /**
     * TC06-02 & TS06-01: Input huruf kecil dan spasi di ujung -> trim & case-insensitive -> T1 ditemukan.
     */
    public function test_tc06_02_cari_kode_huruf_kecil_dan_spasi(): void
    {
        $data = $this->createT1();
        $input = '   ' . strtolower($data['t1']->nomor_tiket) . '   ';

        $this->browse(function (Browser $browser) use ($data, $input) {
            $browser->logout()
                ->visit(route('tracking.publik'))
                ->type('@input-lacak-tiket', $input)
                ->click('@btn-submit-lacak')
                ->waitFor('@timeline-status-card')
                ->assertSee($data['t1']->nomor_tiket)
                ->assertSee($data['t1']->judul);
        });
    }

    /**
     * TC06-03 & TS06-02: Kode TX tidak terdaftar -> tampil pesan tidak ditemukan tanpa error.
     */
    public function test_tc06_03_kode_tidak_terdaftar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit(route('tracking.publik'))
                ->type('@input-lacak-tiket', 'INFRA-9999-XXXX')
                ->click('@btn-submit-lacak')
                ->waitFor('@tracking-not-found')
                ->assertSee('Tiket Tidak Ditemukan')
                ->assertSee('Laporan dengan kode unik tersebut tidak ditemukan.');
        });
    }

    /**
     * TC06-04 & TS06-02: Input kosong atau spasi saja -> ditolak dengan pesan validasi.
     */
    public function test_tc06_04_input_kosong_atau_spasi_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit(route('tracking.publik'))
                ->click('@btn-submit-lacak')
                ->waitFor('@tracking-validation-error')
                ->assertSee('Kode unik / nomor tiket wajib diisi.')
                ->type('@input-lacak-tiket', '     ')
                ->click('@btn-submit-lacak')
                ->waitFor('@tracking-validation-error')
                ->assertSee('Kode unik / nomor tiket wajib diisi.');
        });
    }

    /**
     * TC06-05 & TS06-02: Payload SQLi / XSS -> ditangani aman sebagai teks biasa & tampil pesan tidak ditemukan.
     */
    public function test_tc06_05_payload_sqli_dan_xss_aman(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit(route('tracking.publik'))
                ->type('@input-lacak-tiket', "' OR 1=1 -- <script>alert(1)</script>")
                ->click('@btn-submit-lacak')
                ->waitFor('@tracking-not-found')
                ->assertSee('Laporan dengan kode unik tersebut tidak ditemukan.')
                ->assertDontSee('500 Server Error');
        });
    }
}

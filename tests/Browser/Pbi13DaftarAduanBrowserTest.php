<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * End-to-End Browser Test (Laravel Dusk + ChromeDriver) untuk PBI-13 (Daftar Aduan + Filter)
 * Memverifikasi interaksi antarmuka Chrome sesuai skenario TC01-01 s/d TC01-11.
 */
class Pbi13DaftarAduanBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected User $warga;
    protected Kecamatan $kecamatanCoblong;
    protected Kecamatan $kecamatanGedebage;
    protected KategoriInfrastruktur $kategoriJalan;
    protected KategoriInfrastruktur $kategoriDrainase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin DSDABM Testing',
            'email' => 'admin.dusk@bandung.go.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->warga = User::factory()->create([
            'name' => 'Warga Tester',
            'email' => 'warga.dusk@bandung.go.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
        ]);

        $this->kecamatanCoblong = Kecamatan::create([
            'kode_kecamatan' => '32.73.01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $this->kecamatanGedebage = Kecamatan::create([
            'kode_kecamatan' => '32.73.02',
            'nama_kecamatan' => 'Gedebage',
        ]);

        $kelurahanCoblong = Kelurahan::create([
            'kecamatan_id' => $this->kecamatanCoblong->id,
            'kode_kelurahan' => '32.73.01.1001',
            'nama_kelurahan' => 'Dago',
        ]);

        $kelurahanGedebage = Kelurahan::create([
            'kecamatan_id' => $this->kecamatanGedebage->id,
            'kode_kelurahan' => '32.73.02.1001',
            'nama_kelurahan' => 'Cisaranten Kidul',
        ]);

        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan',
            'deskripsi' => 'Kerusakan jalan',
            'bobot_prioritas' => 2,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase',
            'deskripsi' => 'Saluran drainase',
            'bobot_prioritas' => 1,
        ]);

        $lap1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-001',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $kelurahanCoblong->id,
            'kategori_id' => $this->kategoriJalan->id,
            'judul' => 'Lubang Jalan Dago Atas',
            'deskripsi_kondisi' => 'Aspal berlubang cukup parah di depan minimarket.',
            'latitude' => -6.8850,
            'longitude' => 107.6150,
            'foto_bukti_sebelum' => 'laporan/sebelum/test1.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);
        $lap1->timestamps = false;
        $lap1->created_at = Carbon::now()->subDays(2);
        $lap1->save();

        $lap2 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-002',
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $kelurahanGedebage->id,
            'kategori_id' => $this->kategoriDrainase->id,
            'judul' => 'Saluran Drainase Meluap',
            'deskripsi_kondisi' => 'Drainase tersumbat endapan lumpur.',
            'latitude' => -6.9500,
            'longitude' => 107.6800,
            'foto_bukti_sebelum' => 'laporan/sebelum/test2.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);
        $lap2->timestamps = false;
        $lap2->created_at = Carbon::now()->subDays(5);
        $lap2->save();
    }

    /**
     * Browser TC01-01 s/d TC01-03: Menampilkan daftar, pencarian tiket valid, dan pencarian tidak ditemukan.
     */
    public function test_browser_daftar_aduan_dan_pencarian(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->assertSee('Daftar Aduan Kerusakan Infrastruktur')
                ->assertSee('INFRA-001')
                ->assertSee('INFRA-002');

            // TC01-02: Cari nomor tiket valid
            $browser->visit(route('admin.verifikasi.index', ['search' => 'INFRA-001']))
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002');

            // TC01-03: Cari kata kunci tidak tersedia
            $browser->visit(route('admin.verifikasi.index', ['search' => 'KEY_INVALID_TIDAK_TERSEDIA']))
                ->assertSee('Data laporan tidak ditemukan')
                ->assertDontSee('INFRA-001');
        });
    }

    /**
     * Browser TC01-04 s/d TC01-08: Penyaringan status, kategori, kecamatan, dan kombinasi filter.
     */
    public function test_browser_filter_dan_kombinasi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin);

            // TC01-04: Filter status
            $browser->visit(route('admin.verifikasi.index', ['status' => 'menunggu_verifikasi']))
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002');

            // TC01-05: Filter kategori
            $browser->visit(route('admin.verifikasi.index', ['kategori_id' => $this->kategoriJalan->id]))
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002');

            // TC01-06: Filter kecamatan
            $browser->visit(route('admin.verifikasi.index', ['kecamatan_id' => $this->kecamatanCoblong->id]))
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002');

            // TC01-08: Kombinasi status + kecamatan
            $browser->visit(route('admin.verifikasi.index', [
                'status' => 'menunggu_verifikasi',
                'kecamatan_id' => $this->kecamatanCoblong->id,
            ]))
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002');
        });
    }

    /**
     * Browser TC01-11: Guest belum login diarahkan ke login page.
     */
    public function test_browser_guest_diarahkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('admin.verifikasi.index'))
                ->assertPathIs('/login');
        });
    }
}

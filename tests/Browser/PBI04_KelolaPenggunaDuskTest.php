<?php

namespace Tests\Browser;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Terintegrasi PBI-04: Kelola Pengguna (CRUD Akun & Proteksi Integritas)
 * Menjalankan seluruh 12 Test Case Resmi (TC01-01 s/d TC01-12) dari Jira / Spreadsheet.
 */
class PBI04_KelolaPenggunaDuskTest extends DuskTestCase
{
    /**
     * TC01-01: Admin A1 membuka menu Kelola Pengguna
     */
    public function test_tc01_01(): void
    {
        User::where('name', 'like', 'AAA%')->delete();

        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0101.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create([
            'name' => 'AAA Ujang Teknisi [PBI04]',
            'email' => 'ujang.tc0101.'.uniqid().'@bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $petugas) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index', ['search' => $petugas->name]))
                ->assertSee('Kelola Pengguna')
                ->assertPresent('@search-input')
                ->assertPresent('@role-select')
                ->assertSee($petugas->name)
                ->assertSee($petugas->email);
        });
    }

    /**
     * TC01-02: Cari pengguna berdasarkan nama dan email secara terpisah
     */
    public function test_tc01_02(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0102.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $rand = rand(100, 999);
        $uniqueKey = 'Siti'.$rand;
        $u2 = User::factory()->create([
            'name' => 'Siti Aminah [PBI04] '.$rand,
            'email' => strtolower($uniqueKey).'.pbi04@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $uOther = User::factory()->create([
            'name' => 'Bambang Lain [PBI04] '.$rand,
            'email' => 'bambang.lain.pbi04.'.uniqid().'@test.com',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u2, $uOther, $uniqueKey) {
            $browser->loginAs($admin);

            // 1. Cari berdasarkan Nama
            $browser->visit(route('admin.users.index'))
                ->type('@search-input', $uniqueKey)
                ->click('@search-btn')
                ->waitForText($u2->name)
                ->assertSee($u2->name)
                ->assertDontSee($uOther->name);

            // 2. Cari berdasarkan Email
            $browser->visit(route('admin.users.index'))
                ->type('@search-input', $u2->email)
                ->click('@search-btn')
                ->waitForText($u2->email)
                ->assertSee($u2->name)
                ->assertDontSee($uOther->name);
        });
    }

    /**
     * TC01-03: Cari kata kunci tanpa kecocokan
     */
    public function test_tc01_03(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0103.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index'))
                ->type('@search-input', 'TidakAdaUserXYZ')
                ->click('@search-btn')
                ->waitForText('Tidak ada data pengguna ditemukan.')
                ->assertSee('Tidak ada data pengguna ditemukan.')
                ->assertDontSee('500 Server Error');
        });
    }

    /**
     * TC01-04: Klik Tambah Pengguna -> isi seluruh data valid -> Simpan
     */
    public function test_tc01_04(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0104.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $rudiName = 'Rudi [PBI04]';
        $uniqueEmail = 'rudi.pbi04.'.uniqid().'@bandung.go.id';

        $this->browse(function (Browser $browser) use ($admin, $rudiName, $uniqueEmail) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.create'))
                ->type('name', $rudiName)
                ->type('email', $uniqueEmail)
                ->type('phone', '08123456789')
                ->select('role', 'petugas')
                ->type('password', 'password123')
                ->type('password_confirmation', 'password123')
                ->click('@submit-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('berhasil ditambahkan')
                ->type('@search-input', $uniqueEmail)
                ->click('@search-btn')
                ->waitForText($rudiName)
                ->assertSee($rudiName)
                ->assertSee($uniqueEmail);
        });

        $this->assertDatabaseHas('users', [
            'name' => $rudiName,
            'email' => $uniqueEmail,
            'is_active' => true,
        ]);
    }

    /**
     * TC01-05: Tambah pengguna dengan email yang sudah terdaftar
     */
    public function test_tc01_05(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0105.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Budi Terdaftar [PBI04]',
            'email' => 'budi.duplikat.pbi04.'.uniqid().'@bandung.go.id',
            'role' => 'petugas',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u1) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.create'))
                ->type('name', 'Budi Gagal Duplikat [PBI04]')
                ->type('email', $u1->email)
                ->type('phone', '081299998888')
                ->select('role', 'petugas')
                ->type('password', 'password123')
                ->type('password_confirmation', 'password123')
                ->click('@submit-btn')
                ->waitForText('Email tersebut sudah terdaftar')
                ->assertSee('Email tersebut sudah terdaftar');
        });
    }

    /**
     * TC01-06: Pilih Ubah pada U1 -> perbarui nama & nomor telepon -> Simpan
     */
    public function test_tc01_06(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0106.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Budi Awal [PBI04]',
            'email' => 'budi.edit.pbi04.'.uniqid().'@bandung.go.id',
            'phone' => '0811112222',
            'role' => 'petugas',
        ]);

        $namaBaru = 'Budi S. Teknik [PBI04]';

        $this->browse(function (Browser $browser) use ($admin, $u1, $namaBaru) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.edit', $u1->id))
                ->clear('name')
                ->type('name', $namaBaru)
                ->clear('phone')
                ->type('phone', '081299990000')
                ->click('@submit-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('berhasil diperbarui')
                ->visit(route('admin.users.index', ['search' => $u1->email]))
                ->waitForText($namaBaru)
                ->assertSee($namaBaru);
        });

        $u1->refresh();
        $this->assertEquals($namaBaru, $u1->name);
        $this->assertEquals('081299990000', $u1->phone);
    }

    /**
     * TC01-07: Pilih Hapus pada U1 -> konfirmasi (U1 belum memiliki transaksi)
     */
    public function test_tc01_07(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0107.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Budi Siap Hapus [PBI04]',
            'email' => 'budi.hapus.pbi04.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u1) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index', ['search' => $u1->name]))
                ->waitFor("@delete-btn-{$u1->id}")
                ->assertSee($u1->name)
                ->click("@delete-btn-{$u1->id}")
                ->waitFor('#deleteModal')
                ->click('@confirm-delete-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('Pengguna berhasil dihapus');
        });

        $this->assertDatabaseMissing('users', ['id' => $u1->id]);
    }

    /**
     * TC01-08: Pilih Hapus pada U2 (U2 sudah memiliki transaksi laporan)
     */
    public function test_tc01_08(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0108.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u2 = User::factory()->create([
            'name' => 'Siti Punya Laporan [PBI04]',
            'email' => 'siti.laporan.pbi04.'.uniqid().'@gmail.com',
            'role' => 'warga',
        ]);

        $kelurahan = Kelurahan::first() ?? Kelurahan::factory()->create();
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::factory()->create();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'LP-PBI04-'.rand(100, 999),
            'warga_id' => $u2->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Jalan Berlubang Dekat Rumah',
            'deskripsi_kondisi' => 'Kondisi cukup membahayakan',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
            'foto_bukti_sebelum' => 'laporan/dummy.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u2) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index', ['search' => $u2->name]))
                ->waitFor("@delete-btn-{$u2->id}")
                ->assertSee($u2->name)
                ->click("@delete-btn-{$u2->id}")
                ->waitFor('#deleteModal')
                ->click('@confirm-delete-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('riwayat transaksi')
                ->assertSee('dinonaktifkan');
        });

        $this->assertDatabaseHas('users', ['id' => $u2->id]);
        $this->assertDatabaseHas('laporan_kerusakan', ['id' => $laporan->id]);
    }

    /**
     * TC01-09: A1 login; U3 sudah memiliki transaksi disposisi. Pilih Hapus pada U3.
     */
    public function test_tc01_09(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0109.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u3 = User::factory()->create([
            'name' => 'Budi Petugas Disposisi [PBI04]',
            'email' => 'budi.disp.pbi04.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $kelurahan = Kelurahan::first() ?? Kelurahan::factory()->create();
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::factory()->create();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'LP-PBI04-'.rand(100, 999),
            'warga_id' => $admin->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Saluran Air Tersumbat',
            'deskripsi_kondisi' => 'Genangan air meluap',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
            'foto_bukti_sebelum' => 'laporan/dummy.jpg',
            'status' => 'diproses',
        ]);

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'DP-001-'.rand(100, 999),
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $u3->id,
            'tanggal_disposisi' => now(),
            'tenggat_waktu' => now()->addDays(3),
            'catatan_instruksi' => 'Segera tangani ke lokasi DP-001',
            'status_penugasan' => 'ditugaskan',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u3) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index', ['search' => $u3->name]))
                ->waitFor("@delete-btn-{$u3->id}")
                ->assertSee($u3->name)
                ->click("@delete-btn-{$u3->id}")
                ->waitFor('#deleteModal')
                ->click('@confirm-delete-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('riwayat transaksi')
                ->assertSee('dinonaktifkan');
        });

        $this->assertDatabaseHas('users', ['id' => $u3->id]);
    }

    /**
     * TC01-10: Pilih Nonaktifkan pada U2 -> konfirmasi -> periksa laporan
     */
    public function test_tc01_10(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI04]',
            'email' => 'admin.tc0110.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u2 = User::factory()->create([
            'name' => 'Siti Nonaktif Utuh [PBI04]',
            'email' => 'siti.nonaktif.pbi04.'.uniqid().'@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kelurahan = Kelurahan::first() ?? Kelurahan::factory()->create();
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::factory()->create();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'LP-UTUH-'.rand(100, 999),
            'warga_id' => $u2->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Lampu Jalan Rusak LP-001',
            'deskripsi_kondisi' => 'Penerangan mati sejak kemarin',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
            'foto_bukti_sebelum' => 'laporan/dummy.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u2) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index', ['search' => $u2->name]))
                ->waitFor("@toggle-active-btn-{$u2->id}")
                ->click("@toggle-active-btn-{$u2->id}")
                ->waitForLocation('/admin/users')
                ->assertSee('dinonaktifkan');
        });

        $this->assertDatabaseHas('users', [
            'id' => $u2->id,
            'is_active' => 0,
        ]);

        $this->assertDatabaseHas('laporan_kerusakan', [
            'id' => $laporan->id,
            'warga_id' => $u2->id,
        ]);
    }

    /**
     * TC01-11: Login ditolak untuk akun yang dinonaktifkan
     */
    public function test_tc01_11(): void
    {
        $rawPassword = 'PasswordSiti123!';
        $u2 = User::factory()->create([
            'name' => 'Siti Dinonaktifkan [PBI04]',
            'email' => 'siti.blocked.pbi04.'.uniqid().'@gmail.com',
            'password' => Hash::make($rawPassword),
            'role' => 'warga',
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($u2, $rawPassword) {
            $browser->logout()
                ->visit(route('login'))
                ->type('email', $u2->email)
                ->type('password', $rawPassword)
                ->press('Masuk')
                ->waitForText('Akun Anda sedang dinonaktifkan oleh administrator.')
                ->assertSee('Akun Anda sedang dinonaktifkan oleh administrator.')
                ->assertPathIs('/login');
        });
    }

    /**
     * TC01-12: Warga tidak dapat membuka Kelola Pengguna.
     * Request mutasi langsung diuji pada Pbi04CrudUserJiraTestCaseTest.
     */
    public function test_tc01_12(): void
    {
        $warga = User::factory()->create([
            'name' => 'Siti Warga [PBI04 TC01-12]',
            'email' => 'siti.tc0112.'.uniqid().'@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('admin.users.index'))
                ->assertSee('403')
                ->assertSee('Wewenang Tidak Mencukupi');
        });
    }
}

<?php

namespace Tests\Browser;

use App\Data\UserLogData;
use App\Models\User;
use App\Models\UserLog;
use App\Services\UserLogService;
use App\Services\UserService;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Mockery;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Terintegrasi PBI-06: Pencatatan Aktivitas dan Log Akun Pengguna (Audit Trail)
 * Mencakup seluruh 5 Test Case (TC-LOG-01 s/d TC-LOG-05).
 */
class PBI06_LogAktivitasAuditDuskTest extends DuskTestCase
{
    /**
     * TC-LOG-01: Admin menonaktifkan akun K1 dan sistem mencatat audit log 'Nonaktivasi Akun'.
     */
    public function test_tc_log_01_nonaktifkan_akun_dan_catat_audit_log(): void
    {
        $a1 = User::factory()->create([
            'name' => 'Admin A1 [PBI06]',
            'email' => 'admin.a1.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $k1 = User::factory()->create([
            'name' => 'Pegawai K1 Nonaktif [PBI06]',
            'email' => 'k1.nonaktif.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($a1, $k1) {
            $browser->loginAs($a1)
                ->visit(route('admin.users.index', ['search' => $k1->name]))
                ->waitFor("@toggle-active-btn-{$k1->id}")
                ->click("@toggle-active-btn-{$k1->id}")
                ->waitForLocation('/admin/users')
                ->assertSee('dinonaktifkan')
                ->visit(route('admin.user-logs.index'))
                ->assertSee('Log Aktivitas Akun')
                ->assertSee($a1->name)
                ->assertSee($k1->name)
                ->assertSee('Nonaktivasi Akun');
        });

        $this->assertDatabaseHas('users', [
            'id' => $k1->id,
            'is_active' => false,
        ]);
    }

    /**
     * TC-LOG-02: Admin mengaktifkan kembali akun K2 dan sistem mencatat audit log 'Aktivasi Akun'.
     */
    public function test_tc_log_02_aktivasi_kembali_akun_dan_catat_audit_log(): void
    {
        $a1 = User::factory()->create([
            'name' => 'Admin A1 [PBI06]',
            'email' => 'admin.a1.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $k2 = User::factory()->create([
            'name' => 'Pegawai K2 Aktif [PBI06]',
            'email' => 'k2.aktif.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => false,
            'deactivated_at' => now()->subDay(),
        ]);

        $this->browse(function (Browser $browser) use ($a1, $k2) {
            $browser->loginAs($a1)
                ->visit(route('admin.users.index', ['search' => $k2->name]))
                ->waitFor("@toggle-active-btn-{$k2->id}")
                ->click("@toggle-active-btn-{$k2->id}")
                ->waitForLocation('/admin/users')
                ->assertSee('diaktifkan')
                ->visit(route('admin.user-logs.index'))
                ->assertSee('Log Aktivitas Akun')
                ->assertSee($a1->name)
                ->assertSee($k2->name)
                ->assertSee('Aktivasi Akun');
        });

        $this->assertDatabaseHas('users', [
            'id' => $k2->id,
            'is_active' => true,
        ]);
    }

    /**
     * TC-LOG-03: K2 dinonaktifkan, login ditolak sistem dan tidak ada sesi terbentuk.
     */
    public function test_tc_log_03_penolakan_login_akun_nonaktif(): void
    {
        $rawPassword = 'PasswordK2123!';
        $k2 = User::factory()->create([
            'name' => 'Pegawai K2 Nonaktif Login [PBI06]',
            'email' => 'k2.loginblock.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'password' => Hash::make($rawPassword),
            'role' => 'petugas',
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($k2, $rawPassword) {
            $browser->logout()
                ->visit(route('login'))
                ->type('email', $k2->email)
                ->type('password', $rawPassword)
                ->press('Masuk')
                ->waitForText('Akun Anda sedang dinonaktifkan oleh administrator.')
                ->assertSee('Akun Anda sedang dinonaktifkan oleh administrator.')
                ->assertPathIs('/login');
        });
    }

    /**
     * TC-LOG-04: Filter halaman log aktivitas berdasarkan jenis aksi (account_activated).
     */
    public function test_tc_log_04_filter_halaman_log_berdasarkan_jenis_aksi(): void
    {
        $a1 = User::factory()->create([
            'name' => 'Admin A1 [PBI06]',
            'email' => 'admin.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Target Aktivasi [PBI06]',
            'email' => 'target.act.pbi06.'.uniqid().'@gmail.com',
        ]);

        $u2 = User::factory()->create([
            'name' => 'Target Mutasi [PBI06]',
            'email' => 'target.role.pbi06.'.uniqid().'@gmail.com',
        ]);

        $logService = app(UserLogService::class);
        $logService->log(UserLogData::from([
            'action' => 'account_activated',
            'targetUserId' => $u1->id,
            'oldValue' => ['is_active' => false],
            'newValue' => ['is_active' => true],
            'reason' => 'Pengaktifan kembali akun',
            'actorId' => $a1->id,
        ]));
        $logService->log(UserLogData::from([
            'action' => 'role_changed',
            'targetUserId' => $u2->id,
            'oldValue' => ['role' => 'warga'],
            'newValue' => ['role' => 'petugas'],
            'reason' => 'Promosi staf',
            'actorId' => $a1->id,
        ]));

        $this->browse(function (Browser $browser) use ($a1, $u1, $u2) {
            $browser->loginAs($a1)
                ->visit(route('admin.user-logs.index'))
                ->assertSee('Log Aktivitas Akun')
                ->select('@log-action-select', 'account_activated')
                ->click('@log-filter-btn')
                ->waitForText('Aktivasi Akun')
                ->assertSee('Aktivasi Akun')
                ->assertSee($u1->name)
                ->assertDontSee('Promosi staf');
        });
    }

    /**
     * TC-LOG-05: Atomisitas & Rollback saat pencatatan log audit mengalami kegagalan simpan.
     */
    public function test_tc_log_05_atomisitas_rollback_jika_gagal_simpan_log(): void
    {
        $a1 = User::factory()->create([
            'name' => 'Admin A1 [PBI06]',
            'email' => 'admin.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $k1 = User::factory()->create([
            'name' => 'Karyawan Rollback [PBI06]',
            'email' => 'k1.rollback.pbi06.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $mockLogService = Mockery::mock(UserLogService::class);
        $mockLogService->shouldReceive('log')
            ->andThrow(new \RuntimeException('Database disk full / log write failure simulation'));

        $this->app->instance(UserLogService::class, $mockLogService);

        $userService = app(UserService::class);

        try {
            $userService->toggleUserStatus($k1->id, 'Testing kegagalan log');
            $this->fail('Harusnya melempar RuntimeException saat log gagal simpan.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('log write failure simulation', $e->getMessage());
        }

        // Verifikasi status K1 tidak berubah (tetap aktif)
        $this->assertDatabaseHas('users', [
            'id' => $k1->id,
            'is_active' => 1,
        ]);

        $this->browse(function (Browser $browser) use ($a1, $k1) {
            $browser->loginAs($a1)
                ->visit(route('admin.users.index', ['search' => $k1->name]))
                ->waitForText($k1->name)
                ->assertSee($k1->name)
                ->assertSee('Aktif');
        });
    }
}

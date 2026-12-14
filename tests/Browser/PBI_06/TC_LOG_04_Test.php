<?php

namespace Tests\Browser\PBI_06;

use App\Data\UserLogData;
use App\Models\User;
use App\Services\UserLogService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC-LOG-04: A1 login; data log tersedia.
 * Langkah: Buka halaman Log Aktivitas -> filter berdasarkan jenis aksi (account_activated)
 * Expected: Menampilkan daftar log aktivasi akun secara kronologis.
 */
class TC_LOG_04_Test extends DuskTestCase
{
    public function test_tc_log_04(): void
    {
        $a1 = User::factory()->create([
            'name' => 'Admin A1 [TC-LOG-04]',
            'email' => 'admin.tclog04.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Target Aktivasi [TC-LOG-04]',
            'email' => 'target.act.tclog04.'.uniqid().'@gmail.com',
        ]);

        $u2 = User::factory()->create([
            'name' => 'Target Mutasi [TC-LOG-04]',
            'email' => 'target.role.tclog04.'.uniqid().'@gmail.com',
        ]);

        $u3 = User::factory()->create([
            'name' => 'Target Aktivasi Terbaru [TC-LOG-04]',
            'email' => 'target.latest.tclog04.'.uniqid().'@gmail.com',
        ]);

        $logService = app(UserLogService::class);
        $olderLog = $logService->log(UserLogData::from([
            'action' => 'account_activated',
            'targetUserId' => $u1->id,
            'oldValue' => ['is_active' => false],
            'newValue' => ['is_active' => true],
            'reason' => 'Pengaktifan kembali akun',
            'actorId' => $a1->id,
        ]));
        $olderLog->update(['created_at' => now()->subMinute()]);
        $logService->log(UserLogData::from([
            'action' => 'role_changed',
            'targetUserId' => $u2->id,
            'oldValue' => ['role' => 'warga'],
            'newValue' => ['role' => 'petugas'],
            'reason' => 'Promosi staf',
            'actorId' => $a1->id,
        ]));
        $logService->log(UserLogData::from([
            'action' => 'account_activated',
            'targetUserId' => $u3->id,
            'oldValue' => ['is_active' => false],
            'newValue' => ['is_active' => true],
            'reason' => 'Pengaktifan akun terbaru',
            'actorId' => $a1->id,
        ]));

        $this->browse(function (Browser $browser) use ($a1, $u1, $u3) {
            $browser->loginAs($a1)
                ->visit(route('admin.user-logs.index'))
                ->assertSee('Log Aktivitas Akun')
                ->select('@log-action-select', 'account_activated')
                ->click('@log-filter-btn')
                ->waitForText('Aktivasi Akun')
                ->assertSee('Aktivasi Akun')
                ->assertSee($u1->name)
                ->assertSeeInOrder([$u3->name, $u1->name])
                ->assertDontSee('Promosi staf');
        });
    }
}

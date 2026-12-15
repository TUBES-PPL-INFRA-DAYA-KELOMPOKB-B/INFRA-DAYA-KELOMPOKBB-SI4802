<?php

namespace Tests\Browser\PBI22;

use App\Models\Notifikasi;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class TC22_04_UserAksesNotifikasiMilikUserLainDitolak403Test extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC22-04 / AC22-08: Akses notifikasi milik user lain ditolak 403 Forbidden
    public function test_tc22_04_user_akses_notifikasi_milik_user_lain_ditolak_403(): void
    {
        $wargaA = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $wargaB = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $notifMilikB = Notifikasi::create([
            'user_id' => $wargaB->id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Notifikasi Rahasia B',
            'pesan' => 'Hanya untuk user B.',
            'tautan' => route('warga.laporan.saya', [], false),
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);

        $this->browse(function (Browser $browser) use ($wargaA, $notifMilikB) {
            $browser->visualLogin($wargaA)
                ->step('TC22-04: User A mencoba mengakses URL notifikasi milik User B')
                ->visit(route('notifikasi.baca', $notifMilikB->id))
                ->waitForText('403', 5)
                ->assertSee('403')
                ->success('TC22-04 SELESAI: Akses ditolak dengan 403 Forbidden.');
        });

        $this->assertDatabaseHas('notifikasi', [
            'id' => $notifMilikB->id,
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
    }
}

<?php

namespace Tests\Browser\PBI22;

use App\Models\Notifikasi;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class AC22_07_TandaiSemuaDibacaDanBatasDropdownNotifikasiTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // AC22-07: Tandai semua sebagai dibaca membuat badge menjadi 0, dropdown maksimal 10 item, dan /notifikasi memuat daftar
    public function test_ac22_07_tandai_semua_dibaca_halaman_notifikasi_dan_batas_dropdown(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        for ($i = 1; $i <= 12; $i++) {
            Notifikasi::create([
                'user_id' => $warga->id,
                'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
                'judul' => "Notifikasi Uji #{$i}",
                'pesan' => "Pesan notifikasi ke-{$i}.",
                'tautan' => route('warga.laporan.saya', [], false),
                'status' => Notifikasi::STATUS_BELUM_DIBACA,
            ]);
        }

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->visualLogin($warga)
                ->step('AC22-07: Memeriksa jumlah badge (12) dan batas maksimal 10 item pada dropdown')
                ->visit(route('warga.laporan.saya'))
                ->waitFor('@notifikasi-badge', 5)
                ->assertSeeIn('@notifikasi-badge', '12')
                ->click('@notifikasi-bell-btn')
                ->waitFor('@notifikasi-panel', 5);

            $dropdownCount = (int) ($browser->script("return document.querySelectorAll('[dusk^=\"notifikasi-item-\"]').length;")[0] ?? 0);
            $this->assertLessThanOrEqual(10, $dropdownCount);

            $browser->step('Membuka halaman /notifikasi dan klik Tandai Semua Sebagai Dibaca')
                ->visit(route('notifikasi.index'))
                ->waitForText('Pusat Notifikasi', 5)
                ->assertSee('Notifikasi Uji #12')
                ->click('@notifikasi-page-tandai-semua-btn')
                ->waitForText('0', 5)
                ->assertMissing('@notifikasi-badge')
                ->success('AC22-07 SELESAI: Seluruh notifikasi ditandai sudah dibaca dan badge hilang.');
        });

        $this->assertSame(0, Notifikasi::where('user_id', $warga->id)->belumDibaca()->count());
    }
}

<?php

namespace Tests\Browser\PBI_10;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-05
 * Jenis       : Exception
 * Skenario    : Sistem menangani permintaan terhadap kategori yang tidak ditemukan.
 * Test Case   : TC-KK-08
 */
class TC_KK_08_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menangani kategori yang tidak ditemukan (PBI-10)
    public function test_sistem_menangani_kategori_yang_tidak_ditemukan(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk08.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $nonExistentId = 999999;

        $this->browse(function (Browser $browser) use ($admin, $nonExistentId) {
            $browser->loginAs($admin)
                ->visit("/admin/kategori/{$nonExistentId}/edit")
                ->pause(2000)
                ->assertSee('404')
                ->pause(2000);
        });
    }
}


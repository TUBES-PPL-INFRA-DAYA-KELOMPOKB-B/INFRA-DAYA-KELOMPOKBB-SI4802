<?php

namespace Tests\Browser\PBI_10;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-06
 * Jenis       : Exception
 * Skenario    : Pengguna tanpa kewenangan tidak dapat mengelola kategori.
 * Test Case   : TC-KK-09
 */
class TC_KK_09_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: pengguna tanpa kewenangan tidak dapat mengelola kategori (PBI-10)
    public function test_pengguna_tanpa_kewenangan_tidak_dapat_mengelola_kategori(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.kk09.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->loginAs($warga)
                ->visit(route('admin.kategori.index'))
                ->pause(2000)
                ->assertSee('403')
                ->pause(2000);
        });
    }
}


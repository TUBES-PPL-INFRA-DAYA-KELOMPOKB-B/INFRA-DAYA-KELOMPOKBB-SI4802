<?php

namespace Tests\Browser\PBI_10;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-02
 * Jenis       : Exception
 * Skenario    : Admin menambahkan kategori baru dengan data valid maupun nama kategori kosong.
 * Test Case   : TC-KK-03
 */
class TC_KK_03_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin menambahkan kategori dengan nama kategori kosong (PBI-10)
    public function test_admin_menambahkan_kategori_dengan_nama_kategori_kosong(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk03.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.create'))
                ->pause(2000)
                ->script("document.getElementById('nama_kategori').removeAttribute('required');");

            $browser->select('tingkat_keparahan_default', 'sedang')
                ->pause(1200)
                ->type('deskripsi', 'Deskripsi tanpa nama kategori')
                ->pause(2000)
                ->click('@submit-btn')
                ->pause(2000)
                ->assertPathIs('/admin/kategori/create');
        });
    }
}


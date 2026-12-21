<?php

namespace Tests\Browser\PBI_11;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-04
 * Jenis       : Exception
 * Skenario    : Sistem menangani kondisi ketika nilai tingkat keparahan default tidak tersedia.
 * Test Case   : TC-TK-05
 */
class TC_TK_05_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menangani kategori tanpa tingkat keparahan default (PBI-11)
    public function test_sistem_menangani_kategori_tanpa_tingkat_keparahan_default(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.tk05.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.create'))
                ->pause(2500)
                ->type('nama_kategori', 'Kategori Tanpa Keparahan')
                ->pause(1200)
                ->script("var s = document.getElementById('tingkat_keparahan_default'); if (s) { s.removeAttribute('required'); s.value = ''; }");

            $browser->click('@submit-btn')
                ->pause(2500)
                ->assertPathIs('/admin/kategori/create')
                ->assertSee('Tingkat keparahan default wajib dipilih.');
        });
    }
}


<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-01
 * Jenis       : Normal
 * Skenario    : Admin DSDABM melihat daftar kategori kerusakan yang tersedia.
 * Test Case   : TC-KK-01
 */
class TC_KK_01_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin melihat daftar kategori kerusakan (PBI-10)
    public function test_admin_melihat_daftar_kategori_kerusakan(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk01.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Rusak dan Berlubang',
            'deskripsi' => 'Kerusakan pada permukaan aspal jalan kota',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.index'))
                ->pause(2000)
                ->assertSee('Kategori Infrastruktur')
                ->assertSee($kategori->nama_kategori)
                ->assertSee('Tinggi')
                ->pause(2000);
        });
    }
}


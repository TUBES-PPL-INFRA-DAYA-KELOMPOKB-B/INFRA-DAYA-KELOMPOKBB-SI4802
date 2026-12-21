<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-07
 * Jenis       : Exception
 * Skenario    : Sistem menangani kegagalan penyimpanan tanpa menghasilkan perubahan sebagian.
 * Test Case   : TC-KK-10
 */
class TC_KK_10_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menangani kegagalan penyimpanan nama duplikat (PBI-10)
    public function test_sistem_menangani_kegagalan_penyimpanan_nama_duplikat(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk10.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Penerangan Jalan Umum (PJU)',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $initialCount = KategoriInfrastruktur::count();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.create'))
                ->pause(2000)
                ->type('nama_kategori', 'Penerangan Jalan Umum (PJU)')
                ->pause(1200)
                ->select('tingkat_keparahan_default', 'tinggi')
                ->pause(1200)
                ->type('deskripsi', 'Uji coba duplikasi kategori')
                ->pause(2000)
                ->click('@submit-btn')
                ->pause(2000)
                ->assertPathIs('/admin/kategori/create')
                ->assertSee('sudah digunakan');
        });

        $this->assertEquals($initialCount, KategoriInfrastruktur::count());
    }
}


<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-03
 * Jenis       : Normal / Exception
 * Skenario    : Admin mengubah informasi kategori dan membatalkan perubahan.
 * Test Case   : TC-KK-05
 */
class TC_KK_05_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin membatalkan perubahan kategori (PBI-10)
    public function test_admin_membatalkan_perubahan_kategori(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk05.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Kategori Asli Tidak Berubah',
            'deskripsi' => 'Deskripsi tetap',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.edit', $kategori->id))
                ->pause(2000)
                ->clear('nama_kategori')
                ->type('nama_kategori', 'Kategori Batal Diedit')
                ->pause(2000)
                ->clickLink('Batal')
                ->waitForLocation('/admin/kategori')
                ->pause(2000)
                ->assertSee('Kategori Infrastruktur')
                ->assertSee('Kategori Asli Tidak Berubah')
                ->assertDontSee('Kategori Batal Diedit');
        });

        $this->assertDatabaseHas('kategori_infrastruktur', [
            'id' => $kategori->id,
            'nama_kategori' => 'Kategori Asli Tidak Berubah',
        ]);
    }
}


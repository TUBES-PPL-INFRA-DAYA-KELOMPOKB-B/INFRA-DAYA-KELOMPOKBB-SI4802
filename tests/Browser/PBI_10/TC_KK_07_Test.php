<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-04
 * Jenis       : Normal / Exception
 * Skenario    : Admin menghapus kategori melalui konfirmasi atau membatalkan penghapusan.
 * Test Case   : TC-KK-07
 */
class TC_KK_07_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin membatalkan penghapusan kategori (PBI-10)
    public function test_admin_membatalkan_penghapusan_kategori(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk07.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Kategori Batal Dihapus',
            'deskripsi' => 'Data ini harus tetap tersimpan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.index'))
                ->waitForText('Kategori Batal Dihapus', 10)
                ->pause(1500)
                ->script("confirmDelete('/admin/kategori/{$kategori->id}', '{$kategori->nama_kategori}');");

            $browser->waitFor('#deleteModal:not(.hidden)')
                ->pause(2000)
                ->assertSee('Konfirmasi Hapus Kategori')
                ->press('Batal')
                ->waitUntilMissing('#deleteModal:not(.hidden)')
                ->pause(2000)
                ->assertSee('Kategori Batal Dihapus');
        });

        $this->assertDatabaseHas('kategori_infrastruktur', [
            'id' => $kategori->id,
            'nama_kategori' => 'Kategori Batal Dihapus',
        ]);
    }
}


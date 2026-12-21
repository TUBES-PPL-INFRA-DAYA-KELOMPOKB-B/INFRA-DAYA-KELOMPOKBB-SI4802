<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-04
 * Jenis       : Normal
 * Skenario    : Admin menghapus kategori melalui konfirmasi atau membatalkan penghapusan.
 * Test Case   : TC-KK-06
 */
class TC_KK_06_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin menghapus kategori melalui konfirmasi (PBI-10)
    public function test_admin_menghapus_kategori_melalui_konfirmasi(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk06.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Kategori Yang Akan Dihapus',
            'deskripsi' => 'Kategori ini belum memiliki laporan',
            'tingkat_keparahan_default' => 'rendah',
            'bobot_prioritas' => 1,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.index'))
                ->waitForText('Kategori Yang Akan Dihapus', 10)
                ->pause(1500)
                ->script("confirmDelete('/admin/kategori/{$kategori->id}', '{$kategori->nama_kategori}');");

            $browser->waitFor('#deleteModal:not(.hidden)')
                ->pause(2000)
                ->assertSee('Konfirmasi Hapus Kategori')
                ->press('Ya, Hapus')
                ->waitForLocation('/admin/kategori')
                ->pause(2000)
                ->assertSee('berhasil dihapus')
                ->assertDontSee('Kategori Yang Akan Dihapus');
        });

        $this->assertDatabaseMissing('kategori_infrastruktur', [
            'id' => $kategori->id,
        ]);
    }
}


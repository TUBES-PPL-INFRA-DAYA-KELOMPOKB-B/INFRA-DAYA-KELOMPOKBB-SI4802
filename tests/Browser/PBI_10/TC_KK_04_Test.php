<?php

namespace Tests\Browser\PBI_10;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-03
 * Jenis       : Normal
 * Skenario    : Admin mengubah informasi kategori dan membatalkan perubahan.
 * Test Case   : TC-KK-04
 */
class TC_KK_04_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin mengubah informasi kategori (PBI-10)
    public function test_admin_mengubah_informasi_kategori(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk04.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Kategori Sebelum Diubah',
            'deskripsi' => 'Deskripsi lama',
            'tingkat_keparahan_default' => 'rendah',
            'bobot_prioritas' => 1,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.edit', $kategori->id))
                ->pause(2000)
                ->clear('nama_kategori')
                ->type('nama_kategori', 'Kategori Berhasil Diubah')
                ->pause(1200)
                ->select('tingkat_keparahan_default', 'tinggi')
                ->pause(1200)
                ->clear('deskripsi')
                ->type('deskripsi', 'Deskripsi baru yang telah diperbarui')
                ->pause(2000)
                ->click('@submit-btn')
                ->waitForLocation('/admin/kategori')
                ->pause(2000)
                ->assertSee('berhasil diperbarui')
                ->assertSee('Kategori Berhasil Diubah');
        });

        $this->assertDatabaseHas('kategori_infrastruktur', [
            'id' => $kategori->id,
            'nama_kategori' => 'Kategori Berhasil Diubah',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);
    }
}


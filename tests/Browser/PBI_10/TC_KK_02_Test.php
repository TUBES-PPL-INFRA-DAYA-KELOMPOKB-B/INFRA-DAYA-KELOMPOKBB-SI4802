<?php

namespace Tests\Browser\PBI_10;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-KK-02
 * Jenis       : Normal
 * Skenario    : Admin menambahkan kategori baru dengan data valid maupun nama kategori kosong.
 * Test Case   : TC-KK-02
 */
class TC_KK_02_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin menambahkan kategori baru dengan data valid (PBI-10)
    public function test_admin_menambahkan_kategori_baru_dengan_data_valid(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.kk02.'.uniqid().'@bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('admin.kategori.create'))
                ->pause(2000)
                ->type('nama_kategori', 'Jembatan Penyeberangan Orang (JPO)')
                ->pause(1200)
                ->select('tingkat_keparahan_default', 'sedang')
                ->pause(1200)
                ->type('deskripsi', 'Kerusakan lantai plat JPO atau bordes berkarat')
                ->pause(2000)
                ->click('@submit-btn')
                ->waitForLocation('/admin/kategori')
                ->pause(2000)
                ->assertSee('berhasil ditambahkan')
                ->assertSee('Jembatan Penyeberangan Orang (JPO)');
        });

        $this->assertDatabaseHas('kategori_infrastruktur', [
            'nama_kategori' => 'Jembatan Penyeberangan Orang (JPO)',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);
    }
}


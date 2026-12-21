<?php

namespace Tests\Browser\PBI_12;

use App\Models\KategoriInfrastruktur;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS03-01
 * Jenis       : Normal
 * Skenario    : Warga membuka halaman peta dan melihat pilihan kategori.
 * Test Case   : TC03-01
 */
class TC03_01_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga melihat pilihan kategori pada peta (PBI-12)
    public function test_warga_melihat_pilihan_kategori_pada_peta(): void
    {
        $kategori1 = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Rusak',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $kategori2 = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Drainase Tersumbat',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $this->browse(function (Browser $browser) use ($kategori1, $kategori2) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->assertSee('Peta Sebaran Kerusakan')
                ->assertPresent('@filter-kategori')
                ->assertSee($kategori1->nama_kategori)
                ->assertSee($kategori2->nama_kategori)
                ->pause(2500);
        });
    }
}


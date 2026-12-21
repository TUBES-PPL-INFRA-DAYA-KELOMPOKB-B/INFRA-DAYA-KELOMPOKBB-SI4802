<?php

namespace Tests\Browser\PBI_12;

use App\Models\KategoriInfrastruktur;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS03-04
 * Jenis       : Normal
 * Skenario    : Sistem menangani kategori yang belum memiliki laporan.
 * Test Case   : TC03-07
 */
class TC03_07_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: sistem menangani kategori tanpa laporan pada peta (PBI-12)
    public function test_sistem_menangani_kategori_tanpa_laporan_pada_peta(): void
    {
        $kategoriKosong = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Kategori Baru Belum Ada Laporan',
            'tingkat_keparahan_default' => 'rendah',
            'bobot_prioritas' => 1,
        ]);

        $this->browse(function (Browser $browser) use ($kategoriKosong) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->assertSee('Peta Sebaran Kerusakan')
                ->select('@filter-kategori', (string) $kategoriKosong->id)
                ->pause(2500)
                ->assertSelected('@filter-kategori', (string) $kategoriKosong->id)
                ->pause(2500);
        });
    }
}


<?php

namespace Tests\Browser\PBI_12;

use App\Models\KategoriInfrastruktur;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS03-03
 * Jenis       : Normal
 * Skenario    : Warga mengembalikan tampilan peta ke seluruh kategori.
 * Test Case   : TC03-06
 */
class TC03_06_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga mengembalikan tampilan peta ke seluruh kategori (PBI-12)
    public function test_warga_mengembalikan_tampilan_peta_ke_seluruh_kategori(): void
    {
        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Jalan Rusak',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $this->browse(function (Browser $browser) use ($kategori) {
            $browser->visit(route('peta.publik'))
                ->pause(2500)
                ->select('@filter-kategori', (string) $kategori->id)
                ->pause(2500)
                ->select('@filter-kategori', '')
                ->pause(2500)
                ->assertSelected('@filter-kategori', '')
                ->pause(2500);
        });
    }
}


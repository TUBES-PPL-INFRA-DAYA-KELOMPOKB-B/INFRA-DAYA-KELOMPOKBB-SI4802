<?php

namespace Tests\Browser\PBI_11;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : TS-TK-02
 * Jenis       : Normal
 * Skenario    : Warga membuat laporan dan sistem menyimpan nilai tingkat keparahan default bersama laporan.
 * Test Case   : TC-TK-03
 */
class TC_TK_03_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: warga membuat laporan dan sistem menyimpan tingkat keparahan default (PBI-11)
    public function test_warga_membuat_laporan_dan_sistem_menyimpan_tingkat_keparahan_default(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga.tk03.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-031',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-031-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::factory()->create([
            'nama_kategori' => 'Tanggul Jebol Berbahaya',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        $fixtureImage = base_path('tests/Browser/fixtures/sample_kerusakan.jpg');

        $this->browse(function (Browser $browser) use ($warga, $kategori, $kecamatan, $kelurahan, $fixtureImage) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.create'))
                ->pause(2500)
                ->type('judul', 'Tanggul Sungai Jebol Dekat Pemukiman')
                ->pause(1200)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(1200)
                ->type('deskripsi_kondisi', 'Air meluap ke jalan dan membahayakan warga sekitar.')
                ->pause(1200)
                ->select('#kecamatan_select', (string) $kecamatan->id)
                ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                ->pause(1200)
                ->select('#kelurahan_id', (string) $kelurahan->id)
                ->pause(1200);

            if (file_exists($fixtureImage)) {
                $browser->attach('foto_bukti_sebelum', $fixtureImage);
                $browser->pause(1500);
            }

            $browser->click('@submit-btn')
                ->waitForText('berhasil dikirim')
                ->pause(2500)
                ->assertSee('Tanggul Sungai Jebol Dekat Pemukiman');
        });

        $this->assertDatabaseHas('laporan_kerusakan', [
            'judul' => 'Tanggul Sungai Jebol Dekat Pemukiman',
            'kategori_id' => $kategori->id,
            'prioritas' => 'kritis',
        ]);
    }
}


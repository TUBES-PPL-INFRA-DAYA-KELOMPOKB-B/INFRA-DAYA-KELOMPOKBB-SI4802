<?php

namespace Tests\Browser\PBI_33;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-33.4
 * Jenis       : Normal
 * Skenario    : Pimpinan membuka halaman target -> data tampil tanpa tombol ubah (hanya baca).
 * Test Case   : TC-33-04
 */
class TC_33_04_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: pimpinan membuka halaman target hanya baca tanpa tombol ubah (PBI-33)
    public function test_pimpinan_membuka_halaman_target_hanya_baca_tanpa_tombol_ubah(): void
    {
        $pimpinan = User::factory()->create([
            'email' => 'pimpinan.3304.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jembatan / Tanggul Air',
            'deskripsi' => 'Struktur jembatan',
            'tingkat_keparahan_default' => 'kritis',
            'bobot_prioritas' => 4,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 168,
            'updated_by' => null,
        ]);

        $this->browse(function (Browser $browser) use ($pimpinan) {
            $browser->loginAs($pimpinan)
                ->visit(route('sla.standar.index'))
                ->waitForText('Standar Target Waktu SLA', 10)
                ->pause(1200)
                ->assertSee('Mode Hanya Baca (Pimpinan)')
                ->assertSee('Jembatan / Tanggul Air')
                ->assertSee('24 jam')
                ->assertSee('168 jam')
                ->assertMissing('@simpan-standar-btn')
                ->pause(1200);
        });
    }
}


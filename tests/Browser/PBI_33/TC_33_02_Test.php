<?php

namespace Tests\Browser\PBI_33;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-33.2
 * Jenis       : Exception
 * Skenario    : Target penyelesaian < target respons -> ditolak dengan pesan validasi.
 * Test Case   : TC-33-02
 */
class TC_33_02_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: target penyelesaian lebih kecil dari respons ditolak (PBI-33)
    public function test_target_penyelesaian_lebih_kecil_dari_respons_ditolak(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3302.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Saluran air',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        SlaStandar::create([
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 168,
            'updated_by' => null,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $browser->loginAs($admin)
                ->visit(route('sla.standar.index'))
                ->waitForText('Standar Target Waktu SLA', 10)
                ->pause(1200)
                ->clear("@input-respon-{$kategori->id}")
                ->type("@input-respon-{$kategori->id}", '48')
                ->clear("@input-selesai-{$kategori->id}")
                ->type("@input-selesai-{$kategori->id}", '24')
                ->pause(1000)
                ->click('@simpan-standar-btn')
                ->waitFor('@standar-validation-errors', 10)
                ->pause(1200)
                ->assertSee('Target penyelesaian harus lebih besar atau sama dengan target respons.');
        });
    }
}


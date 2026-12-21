<?php

namespace Tests\Browser\PBI_33;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-33.3
 * Jenis       : Exception
 * Skenario    : Nilai kosong, nol, atau negatif -> ditolak dengan pesan validasi.
 * Test Case   : TC-33-03
 */
class TC_33_03_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: nilai kosong nol atau negatif ditolak validasi (PBI-33)
    public function test_nilai_kosong_nol_atau_negatif_ditolak_validasi(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.3303.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Penerangan Jalan Umum',
            'deskripsi' => 'Lampu jalan',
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
                ->type("@input-respon-{$kategori->id}", '0')
                ->clear("@input-selesai-{$kategori->id}")
                ->type("@input-selesai-{$kategori->id}", '-5')
                ->pause(1000)
                ->click('@simpan-standar-btn')
                ->waitFor('@standar-validation-errors', 10)
                ->pause(1200)
                ->assertSee('Target respons minimal 1 jam.')
                ->assertSee('Target penyelesaian minimal 1 jam.');
        });
    }
}


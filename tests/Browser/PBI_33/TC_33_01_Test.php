<?php

namespace Tests\Browser\PBI_33;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-33.1
 * Jenis       : Normal
 * Skenario    : Admin mengubah target kategori dengan nilai valid -> tersimpan, pesan sukses tampil.
 * Test Case   : TC-33-01
 */
class TC_33_01_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: admin mengubah target kategori dengan nilai valid (PBI-33)
    public function test_admin_mengubah_target_kategori_dengan_nilai_valid(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Pengatur SLA',
            'email' => 'admin.3301.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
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
                ->type("@input-respon-{$kategori->id}", '12')
                ->clear("@input-selesai-{$kategori->id}")
                ->type("@input-selesai-{$kategori->id}", '96')
                ->pause(1000)
                ->click('@simpan-standar-btn')
                ->waitForText('Standar target waktu SLA berhasil diperbarui', 10)
                ->pause(1200)
                ->assertSee('Admin Pengatur SLA');
        });

        $this->assertDatabaseHas('sla_standar', [
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 12,
            'target_selesai_jam' => 96,
            'updated_by' => $admin->id,
        ]);
    }
}


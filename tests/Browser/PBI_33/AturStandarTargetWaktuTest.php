<?php

namespace Tests\Browser\PBI_33;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-33: Pengujian End-to-End Atur Standar Target Waktu SLA (PRD Bagian 11: T-33.1 s/d T-33.5 & NFR-04).
 */
class AturStandarTargetWaktuTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function seedStandarScenario(): array
    {
        $admin = User::factory()->create([
            'name' => 'Admin Pengatur SLA',
            'email' => 'admin.pbi33.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => 'Kepala Dinas PBI-33',
            'email' => 'pimpinan.pbi33.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'email' => 'warga.pbi33.'.uniqid().'@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create([
            'email' => 'petugas.pbi33.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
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

        return compact('admin', 'pimpinan', 'warga', 'petugas', 'kategori');
    }

    public function test_admin_mengubah_target_valid_dan_validasi_menolak_input_tidak_valid(): void
    {
        $seeded = $this->seedStandarScenario();
        $admin = $seeded['admin'];
        $kategori = $seeded['kategori'];

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            // 1. T-33.2: Target penyelesaian < target respons -> ditolak dengan pesan validasi
            $browser->loginAs($admin)
                ->visit(route('sla.standar.index'))
                ->waitForText('Standar Target Waktu SLA', 10)
                ->assertSee('Jalan Raya / Trotoar')
                ->clear("@input-respon-{$kategori->id}")
                ->type("@input-respon-{$kategori->id}", '48')
                ->clear("@input-selesai-{$kategori->id}")
                ->type("@input-selesai-{$kategori->id}", '24')
                ->click('@simpan-standar-btn')
                ->waitFor('@standar-validation-errors', 10)
                ->assertSee('Target penyelesaian harus lebih besar atau sama dengan target respons.');

            // 2. T-33.3: Nilai kosong atau nol -> ditolak dengan pesan validasi
            $browser->clear("@input-respon-{$kategori->id}")
                ->type("@input-respon-{$kategori->id}", '0')
                ->clear("@input-selesai-{$kategori->id}")
                ->type("@input-selesai-{$kategori->id}", '24')
                ->click('@simpan-standar-btn')
                ->waitFor('@standar-validation-errors', 10)
                ->assertSee('Target respons minimal 1 jam.');

            // 3. T-33.1: Admin mengisi nilai valid -> tersimpan dan pesan sukses tampil
            $browser->clear("@input-respon-{$kategori->id}")
                ->type("@input-respon-{$kategori->id}", '12')
                ->clear("@input-selesai-{$kategori->id}")
                ->type("@input-selesai-{$kategori->id}", '96')
                ->click('@simpan-standar-btn')
                ->waitForText('Standar target waktu SLA berhasil diperbarui', 10)
                ->assertSee('Admin Pengatur SLA');
        });

        $this->assertDatabaseHas('sla_standar', [
            'kategori_id' => $kategori->id,
            'target_respon_jam' => 12,
            'target_selesai_jam' => 96,
            'updated_by' => $admin->id,
        ]);
    }

    public function test_pimpinan_hanya_baca_dan_warga_petugas_ditolak_403(): void
    {
        $seeded = $this->seedStandarScenario();
        $pimpinan = $seeded['pimpinan'];
        $warga = $seeded['warga'];
        $petugas = $seeded['petugas'];

        $this->browse(function (Browser $browser) use ($pimpinan, $warga, $petugas) {
            // T-33.4: Pimpinan membuka halaman standar -> data tampil tanpa tombol ubah
            $browser->loginAs($pimpinan)
                ->visit(route('sla.standar.index'))
                ->waitForText('Standar Target Waktu SLA', 10)
                ->assertSee('Jalan Raya / Trotoar')
                ->assertSee('24 jam')
                ->assertSee('168 jam')
                ->assertMissing('@simpan-standar-btn');

            // T-33.5: Warga & Petugas ditolak 403
            $browser->loginAs($warga)
                ->visit(route('sla.standar.index'))
                ->waitForText('403', 10)
                ->assertSee('403');

            $browser->loginAs($petugas)
                ->visit(route('sla.standar.index'))
                ->waitForText('403', 10)
                ->assertSee('403');
        });
    }
}


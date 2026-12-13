<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Terintegrasi PBI-05: Pengaturan Role & Hak Akses Pengguna (RBAC)
 * Mencakup seluruh 5 Test Case (TC02-01 s/d TC02-05).
 */
class PBI05_AturRoleAksesDuskTest extends DuskTestCase
{
    /**
     * TC02-01: Filter daftar pengguna berdasarkan peran (Role: Petugas Lapangan).
     */
    public function test_tc02_01_filter_role_petugas_lapangan(): void
    {
        User::where('name', 'like', 'AAA Petugas%')->delete();

        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI05]',
            'email' => 'admin.pbi05.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u2 = User::factory()->create([
            'name' => 'AAA Petugas Khusus U2 [PBI05]',
            'email' => 'petugas.u2.pbi05.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'name' => 'Warga Non Petugas [PBI05]',
            'email' => 'warga.pbi05.'.uniqid().'@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u2, $warga) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.index', ['role' => 'petugas']))
                ->waitForText($u2->name)
                ->assertSee($u2->name)
                ->assertSee('Petugas Lapangan')
                ->assertDontSee($warga->name);
        });
    }

    /**
     * TC02-02: Ubah role pengguna dari Warga menjadi Petugas Lapangan.
     */
    public function test_tc02_02_ubah_role_warga_menjadi_petugas(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI05]',
            'email' => 'admin.pbi05.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Warga Promosi [PBI05]',
            'email' => 'warga.promosi.pbi05.'.uniqid().'@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u1) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.edit', $u1->id))
                ->select('role', 'petugas')
                ->click('@submit-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('berhasil diperbarui')
                ->visit(route('admin.users.index', ['search' => $u1->name]))
                ->waitForText($u1->name)
                ->assertSee($u1->name)
                ->assertSee('Petugas Lapangan');
        });

        $this->assertDatabaseHas('users', [
            'id' => $u1->id,
            'role' => 'petugas',
        ]);
    }

    /**
     * TC02-03: Validasi penolakan role yang tidak valid (manipulasi client-side).
     */
    public function test_tc02_03_validasi_penolakan_role_tidak_valid(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [PBI05]',
            'email' => 'admin.pbi05.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Warga Validasi Role [PBI05]',
            'email' => 'warga.role.pbi05.'.uniqid().'@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $u1) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.edit', $u1->id))
                ->script("document.querySelector('select[name=\"role\"]').innerHTML += '<option value=\"RX\" selected>Invalid RX</option>';");

            $browser->click('@submit-btn')
                ->waitForLocation("/admin/users/{$u1->id}/edit")
                ->assertPathIs("/admin/users/{$u1->id}/edit")
                ->assertSee('Role yang dipilih tidak valid.');
        });

        $this->assertDatabaseHas('users', [
            'id' => $u1->id,
            'role' => 'warga',
        ]);
    }

    /**
     * TC02-04: Pencegahan Admin menurunkan role akunnya sendiri (Anti Self-Demotion).
     */
    public function test_tc02_04_pencegahan_admin_mengubah_role_sendiri(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama [PBI05]',
            'email' => 'admin.pbi05.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.edit', $admin->id))
                ->select('role', 'warga')
                ->click('@submit-btn')
                ->waitForLocation("/admin/users/{$admin->id}/edit")
                ->assertSee('Anda tidak dapat mengubah role akun Anda sendiri');
        });

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    /**
     * TC02-05: RBAC Protection - Warga mengakses Dashboard SLA Pimpinan & Panel Admin langsung via URL.
     */
    public function test_tc02_05_rbac_penolakan_akses_warga_ke_panel_admin_dan_sla(): void
    {
        $u1 = User::factory()->create([
            'name' => 'Warga Terlarang [PBI05]',
            'email' => 'warga.terlarang.pbi05.'.uniqid().'@gmail.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($u1) {
            $browser->loginAs($u1);

            // Akses Panel Admin
            $browser->visit(route('admin.users.index'))
                ->assertSee('403')
                ->assertSee('Wewenang Tidak Mencukupi');

            // Akses Dashboard SLA Pimpinan
            $browser->visit(route('pimpinan.sla.index'))
                ->assertSee('403')
                ->assertSee('Wewenang Tidak Mencukupi');
        });
    }
}

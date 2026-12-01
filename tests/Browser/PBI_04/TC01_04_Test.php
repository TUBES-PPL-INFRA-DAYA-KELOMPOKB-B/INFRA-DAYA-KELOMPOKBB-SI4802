<?php

namespace Tests\Browser\PBI_04;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-04: Klik Tambah Pengguna -> isi seluruh data valid -> Simpan
 * Input: Nama: Rudi, Email: rudi@bandung.go.id, Telp: 08123456789
 * Expected: Akun baru tersimpan di database dengan status aktif dan tampil pada daftar
 */
class TC01_04_Test extends DuskTestCase
{
    public function test_tc01_04(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [TC01-04]',
            'email' => 'admin.tc0104.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $rudiName = 'Rudi [TC01-04]';
        $uniqueEmail = 'rudi.tc0104.'.uniqid().'@bandung.go.id';

        $this->browse(function (Browser $browser) use ($admin, $rudiName, $uniqueEmail) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.create'))
                ->type('name', $rudiName)
                ->type('email', $uniqueEmail)
                ->type('phone', '08123456789')
                ->select('role', 'petugas')
                ->type('password', 'password123')
                ->type('password_confirmation', 'password123')
                ->click('@submit-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('berhasil ditambahkan')
                ->type('@search-input', 'TC01-04')
                ->click('@search-btn')
                ->waitForText($rudiName)
                ->assertSee($rudiName)
                ->assertSee($uniqueEmail);
        });

        $this->assertDatabaseHas('users', [
            'name' => $rudiName,
            'email' => $uniqueEmail,
            'is_active' => true,
        ]);
    }
}

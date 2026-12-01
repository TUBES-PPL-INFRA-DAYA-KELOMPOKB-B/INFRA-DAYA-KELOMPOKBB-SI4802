<?php

namespace Tests\Browser\PBI_04;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC01-06: Pilih Ubah pada U1 -> perbarui nama & nomor telepon -> Simpan
 * Input: Nama: Budi S. Teknik, Telp: 081299990000
 * Expected: Perubahan tersimpan di UI dan database
 */
class TC01_06_Test extends DuskTestCase
{
    public function test_tc01_06(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin A1 [TC01-06]',
            'email' => 'admin.tc0106.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $u1 = User::factory()->create([
            'name' => 'Budi Awal [TC01-06]',
            'email' => 'budi.edit.tc0106.'.uniqid().'@bandung.go.id',
            'phone' => '0811112222',
            'role' => 'petugas',
        ]);

        $namaBaru = 'Budi S. Teknik [TC01-06]';

        $this->browse(function (Browser $browser) use ($admin, $u1, $namaBaru) {
            $browser->loginAs($admin)
                ->visit(route('admin.users.edit', $u1->id))
                ->clear('name')
                ->type('name', $namaBaru)
                ->clear('phone')
                ->type('phone', '081299990000')
                ->click('@submit-btn')
                ->waitForLocation('/admin/users')
                ->assertSee('berhasil diperbarui')
                ->visit(route('admin.users.index', ['search' => 'TC01-06']))
                ->assertSee($namaBaru);
        });

        $u1->refresh();
        $this->assertEquals($namaBaru, $u1->name);
        $this->assertEquals('081299990000', $u1->phone);
    }
}

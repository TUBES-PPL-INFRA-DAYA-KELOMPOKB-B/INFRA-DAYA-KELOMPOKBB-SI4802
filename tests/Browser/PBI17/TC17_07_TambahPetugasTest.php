<?php

namespace Tests\Browser\PBI17;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-07 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Tambah Petugas.
 * Input: Tambah akun petugas (fixture unik per TC).
 * Expected Output: Akun baru aktif, role petugas dan password tersimpan sebagai hash.
 */
class TC17_07_TambahPetugasTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_07_tambah_petugas(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $data = $this->registration();
            $b->visit($url)->click('@btn-create-petugas')->type('@input-name',$data['name'])->type('@input-email',$data['email'])->type('@input-phone',$data['phone'])->type('@input-password',self::PASS)->type('@input-password-confirmation',self::PASS)->press('@btn-submit')->waitForText($data['name'])->refresh()->assertSee($data['phone']);
            $saved = User::where('email',$data['email'])->sole();
            $this->assertSame('petugas',$saved->role);
            $this->assertTrue((bool)$saved->is_active);
            $this->assertTrue(Hash::check(self::PASS,$saved->password));
        };
    }
}

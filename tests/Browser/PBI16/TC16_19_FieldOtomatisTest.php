<?php

namespace Tests\Browser\PBI16;

use App\Models\DisposisiPenugasan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC16-19 [Exception]
 * Prasyarat: Admin, laporan diproses dan akun uji.
 * Langkah Pengujian: Field Otomatis.
 * Input: Field otomatis ditentukan server (fixture unik per TC).
 * Expected Output: Admin, tanggal dan status ditentukan server walau payload diubah.
 */
class TC16_19_FieldOtomatisTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc16_19_field_otomatis(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/disposisi';
            $l = $this->laporan;
            $b->visit($url)->assertSee('Daftar Laporan Siap Disposisi');
            $this->actingAs($this->admin)->post($url,$this->payload()+['admin_id'=>$this->pimpinan->id,'tanggal_disposisi'=>'2001-01-01','status_penugasan'=>'selesai'])->assertSessionHasNoErrors();
            $saved = DisposisiPenugasan::where('laporan_id',$l->id)->sole();
            $this->assertEquals($this->admin->id,$saved->admin_id);
            $this->assertSame('ditugaskan',$saved->status_penugasan);
            $this->assertTrue($saved->tanggal_disposisi->isToday());
        };
    }
}

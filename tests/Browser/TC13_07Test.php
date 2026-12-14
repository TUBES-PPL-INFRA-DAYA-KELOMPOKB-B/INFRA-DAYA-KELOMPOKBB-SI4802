<?php

namespace Tests\Browser;

use Carbon\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsVerifikasiData;
use Tests\DuskTestCase;

/**
 * TC13-07 (Normal)
 * Skenario : ADM1 login dan data tersedia, Pilih periode tanggal laporan.
 * Masukan  : FILTER_TANGGAL
 * Ekspektasi: Sistem menampilkan laporan yang dibuat pada rentang tanggal tersebut.
 */
class TC13_07Test extends DuskTestCase
{
    use SeedsVerifikasiData;

    public function testTC13_07(): void
    {
        $this->browse(function (Browser $browser) {
            $mulai = Carbon::now()->subDays(3)->format('Y-m-d');
            $akhir = Carbon::now()->subDay()->format('Y-m-d');

            $browser->loginAs($this->admin)
                ->visit(route('admin.verifikasi.index'))
                ->pause(2000)
                ->script("
                    document.getElementById('tanggal_mulai').value = '$mulai';
                    document.getElementById('tanggal_akhir').value = '$akhir';
                ");

            $browser->pause(2000)
                ->press('Terapkan Filter')
                ->pause(2000)
                ->waitForText('INFRA-001')
                ->assertSee('INFRA-001')
                ->assertDontSee('INFRA-002')
                ->pause(2000);
        });
    }
}

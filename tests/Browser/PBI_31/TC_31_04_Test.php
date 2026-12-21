<?php

namespace Tests\Browser\PBI_31;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ID Scenario : T-31.4
 * Jenis       : Exception
 * Skenario    : Periode tanpa data menampilkan pesan "Tidak ada data pada periode ini".
 * Test Case   : TC-31-04
 */
class TC_31_04_Test extends DuskTestCase
{
    use DatabaseMigrations;

    // Berfungsi untuk menguji skenario: periode tanpa data menampilkan pesan kosong (PBI-31)
    public function test_periode_tanpa_data_menampilkan_pesan_kosong(): void
    {
        $pimpinan = User::factory()->create([
            'email' => 'pimpinan.3104.'.uniqid().'@dsdabm.bandung.go.id',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($pimpinan) {
            $browser->loginAs($pimpinan)
                ->visit(route('pimpinan.sla.index'))
                ->waitForText('Grafik Capaian SLA', 10)
                ->pause(1000)
                ->select('@sla-filter-periode', 'kustom')
                ->waitFor('@sla-tanggal-mulai', 5)
                ->script("document.getElementById('sla_tanggal_mulai').value = '2024-01-01'; document.getElementById('sla_tanggal_akhir').value = '2024-01-31';");

            $browser->click('@sla-filter-submit')
                ->waitForText('Tidak ada data pada periode ini', 10)
                ->pause(1200)
                ->assertSeeIn('@sla-total-terukur', '0')
                ->assertSeeIn('@sla-capaian-persen', 'Tidak ada data')
                ->assertSeeIn('@sla-empty-state', 'Tidak ada data pada periode ini');
        });
    }
}


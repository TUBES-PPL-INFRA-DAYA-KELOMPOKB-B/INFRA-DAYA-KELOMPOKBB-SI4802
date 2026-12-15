<?php

namespace Tests\Browser\PBI18;

use App\Models\LaporanKerusakan;
use Illuminate\Database\Eloquent\Model;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC18-18 [Exception]
 * Prasyarat: Admin dan surat tugas dengan relasi lengkap.
 * Langkah Pengujian: Data Tidak Lengkap.
 * Input: ID dan kelengkapan data (fixture unik per TC).
 * Expected Output: Koordinat tidak lengkap mencegah pratinjau dan PDF serta memberi pesan.
 */
class TC18_18_DataTidakLengkapTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc18_18_data_tidak_lengkap(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/surat-tugas';
            $l = $this->laporan;
            $d = $this->surat;
            $no = $d->nomor_surat_tugas;
            $list = $url.'?search='.$this->tag;
            $detail = $url.'/'.$d->id;
            $b->visit($list)->assertSee($no);
            // Simulasikan koordinat hilang saat model dibaca. Kolom SQL tetap NOT NULL.
            $dispatcher = Model::getEventDispatcher();
            Model::setEventDispatcher(clone $dispatcher);
            try {
                LaporanKerusakan::retrieved(static function (LaporanKerusakan $row) use ($l) {
                    if ($row->is($l)) {
                        $row->latitude = null;
                    }
                });
                foreach (['', '/pdf', '/cetak'] as $suffix) {
                    $this->actingAs($this->admin)->get($detail.$suffix)
                        ->assertRedirect(route('admin.surat-tugas.index'))
                        ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Koordinat'));
                }
            } finally {
                Model::setEventDispatcher($dispatcher);
            }
        };
    }
}

<?php

namespace Tests\Browser\PBI03;

use App\Models\KategoriInfrastruktur;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-08 [Exception]
 * Prasyarat: W1 login
 * Langkah Pengujian: Kirim payload dengan ID kelurahan fiktif (999)
 * Input: kelurahan_id = 999
 * Expected Output: Validasi gagal (exists validation); data tidak tersimpan
 */
class TC03_08_SubmitKelurahanFiktifTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_08_submit_kelurahan_fiktif_999_ditolak(): void
    {
        $this->seed(WilayahSeeder::class);

        $w1 = User::factory()->create([
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['tingkat_keparahan_default' => 'sedang', 'bobot_prioritas' => 2, 'deskripsi' => 'Deskripsi Jalan']
        );

        $initialCount = \App\Models\LaporanKerusakan::count();

        $this->browse(function (Browser $browser) use ($w1, $kategori) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1000)
                ->typeSlowly('judul', 'Laporan Kelurahan Fiktif', 120)
                ->pause(300)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(300)
                ->attach('foto_bukti_sebelum', dirname(__DIR__).'/fixtures/sample_kerusakan.jpg')
                ->pause(300)
                ->typeSlowly('deskripsi_kondisi', 'Pengujian kelurahan fiktif ID 999.', 100)
                ->pause(400)
                ->script("
                    document.getElementById('kecamatan_select').removeAttribute('required');
                    var kelSel = document.getElementById('kelurahan_id');
                    kelSel.disabled = false;
                    var opt = document.createElement('option');
                    opt.value = '999';
                    opt.text = 'Kelurahan Fiktif';
                    kelSel.appendChild(opt);
                ");

            $browser->select('#kelurahan_id', '999')
                ->pause(600)
                ->click('@submit-btn')
                ->waitForText('Kelurahan yang dipilih tidak valid.')
                ->assertSee('Kelurahan yang dipilih tidak valid.')
                ->pause(1800);
        });

        $this->assertDatabaseCount('laporan_kerusakan', $initialCount);
        $this->assertDatabaseMissing('laporan_kerusakan', [
            'judul' => 'Laporan Kelurahan Fiktif',
        ]);
    }
}

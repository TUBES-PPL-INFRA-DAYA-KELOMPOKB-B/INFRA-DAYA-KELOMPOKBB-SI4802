<?php

namespace Tests\Browser\PBI03;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\User;
use Database\Seeders\WilayahSeeder;
use Tests\PreservedDatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC03-07 [Exception]
 * Prasyarat: W1 login; form terbuka
 * Langkah Pengujian: Kirim payload dengan pasangan kelurahan dan kecamatan yang tidak sinkron
 * Input: kecamatan_id = Coblong; kelurahan_id = Malabar (Lengkong)
 * Expected Output: Validasi server gagal; pesan "Kelurahan tidak sesuai dengan kecamatan." tampil
 */
class TC03_07_SubmitWilayahTidakSinkronTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc03_07_submit_kelurahan_tidak_sesuai_kecamatan_ditolak(): void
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

        $coblong = Kecamatan::where('nama_kecamatan', 'Coblong')->firstOrFail();
        $lengkong = Kecamatan::where('nama_kecamatan', 'Lengkong')->firstOrFail();
        $malabar = Kelurahan::where('kecamatan_id', $lengkong->id)->where('nama_kelurahan', 'Malabar')->firstOrFail();

        $initialCount = \App\Models\LaporanKerusakan::count();

        $this->browse(function (Browser $browser) use ($w1, $kategori, $coblong, $malabar) {
            $browser->maximize()
                ->visualLogin($w1)
                ->visit(route('warga.laporan.create'))
                ->pause(1000)
                ->typeSlowly('judul', 'Laporan Wilayah Tidak Sinkron', 120)
                ->pause(300)
                ->select('kategori_id', (string) $kategori->id)
                ->pause(300)
                ->attach('foto_bukti_sebelum', dirname(__DIR__).'/fixtures/sample_kerusakan.jpg')
                ->pause(300)
                ->typeSlowly('deskripsi_kondisi', 'Pengujian manipulasi payload kecamatan vs kelurahan.', 100)
                ->pause(400)
                ->select('#kecamatan_select', (string) $coblong->id)
                ->pause(700)
                ->script("
                    var form = document.querySelector('form[action*=\"warga/lapor\"]');
                    var hiddenKec = document.createElement('input');
                    hiddenKec.type = 'hidden';
                    hiddenKec.name = 'kecamatan_id';
                    hiddenKec.value = '{$coblong->id}';
                    form.appendChild(hiddenKec);

                    var kelSel = document.getElementById('kelurahan_id');
                    kelSel.disabled = false;
                    var opt = document.createElement('option');
                    opt.value = '{$malabar->id}';
                    opt.text = 'Malabar';
                    kelSel.appendChild(opt);
                ");

            $browser->select('#kelurahan_id', (string) $malabar->id)
                ->pause(600)
                ->click('@submit-btn')
                ->waitForText('Kelurahan tidak sesuai dengan kecamatan.')
                ->assertSee('Kelurahan tidak sesuai dengan kecamatan.')
                ->pause(1800);
        });

        $this->assertDatabaseCount('laporan_kerusakan', $initialCount);
        $this->assertDatabaseMissing('laporan_kerusakan', [
            'judul' => 'Laporan Wilayah Tidak Sinkron',
        ]);
    }
}

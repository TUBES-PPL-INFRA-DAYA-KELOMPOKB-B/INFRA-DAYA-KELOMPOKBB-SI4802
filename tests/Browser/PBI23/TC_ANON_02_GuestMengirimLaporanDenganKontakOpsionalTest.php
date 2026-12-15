<?php

namespace Tests\Browser\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_ANON_02_GuestMengirimLaporanDenganKontakOpsionalTest extends DuskTestCase
{
    /**
     * TC-ANON-02 (Normal):
     * GUEST1 mengirim laporan tanpa login, lalu ADM1 memeriksa halaman detail tiket
     * dan melihat identitas pelapor sebagai "Warga Anonim".
     */
    public function test_tc_anon_02_laporan_anonim_terlihat_oleh_admin_di_detail_tiket(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(
            ['nama_kecamatan' => 'Coblong'],
            ['kode_kecamatan' => '32.73.06']
        );
        $kelurahan = Kelurahan::firstOrCreate(
            ['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id],
            ['kode_kelurahan' => '32.73.06.1001']
        );
        $kategori = KategoriInfrastruktur::first()
            ?? KategoriInfrastruktur::create([
                'nama_kategori' => 'Jalan Raya / Trotoar',
                'deskripsi' => 'Kerusakan jalan dan trotoar',
                'bobot_prioritas' => 3,
            ]);

        $admin = User::where('role', 'admin')->where('is_active', true)->first()
            ?? User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $fixtureFoto = dirname(__DIR__).'/fixtures/sample_kerusakan.jpg';
        $judul = 'Laporan Anonim Detail Admin '.uniqid();

        $this->browse(function (Browser $browser) use ($kecamatan, $kelurahan, $kategori, $admin, $fixtureFoto, $judul) {
            $browser->logout()
                ->step('TC-ANON-02: Guest mengirim laporan anonim tanpa login')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->typeSlowly('judul', $judul, 80)
                ->select('kategori_id', (string) $kategori->id)
                ->typeSlowly('deskripsi_kondisi', 'Kerusakan trotoar di sekitar persimpangan.', 60)
                ->select('#kecamatan_select', (string) $kecamatan->id)
                ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                ->select('#kelurahan_id', (string) $kelurahan->id)
                ->typeSlowly('@patokan-lokasi', 'Jl. Buah Batu No. 45', 80)
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10);

            $laporan = LaporanKerusakan::where('judul', $judul)->latest('id')->firstOrFail();

            $browser->visualLogin($admin)
                ->step('Admin membuka detail tiket untuk melihat pelapor Warga Anonim')
                ->visit(route('admin.verifikasi.show', $laporan->id))
                ->waitForText($laporan->nomor_tiket, 5)
                ->assertSee('Warga Anonim')
                ->assertSee($judul)
                ->success('TC-ANON-02 SELESAI: Laporan anonim tampil sebagai Warga Anonim di panel Admin.');
        });
    }
}

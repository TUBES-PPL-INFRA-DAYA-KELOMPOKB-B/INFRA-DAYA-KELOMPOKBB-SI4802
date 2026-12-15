<?php

namespace Tests\Browser\PBI23;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_ANON_01_GuestMengirimLaporanValidTanpaLoginTest extends DuskTestCase
{
    /**
     * TC-ANON-01 (Normal):
     * GUEST1 membuka form pengaduan publik tanpa login, mengisi seluruh kolom wajib,
     * mengunggah FOTO_VALID, lalu klik "Kirim Laporan" dan memperoleh nomor tiket.
     */
    public function test_tc_anon_01_guest_mengirim_laporan_valid_tanpa_login(): void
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

        $fixtureFoto = dirname(__DIR__).'/fixtures/sample_kerusakan.jpg';

        $this->browse(function (Browser $browser) use ($kecamatan, $kelurahan, $kategori, $fixtureFoto) {
            $browser->logout()
                ->step('TC-ANON-01: Guest membuka form pengaduan publik tanpa login')
                ->visit(route('warga.laporan.create'))
                ->waitFor('#leafletMap', 5)
                ->step('Mengisi judul, kategori, dan deskripsi kerusakan secara perlahan')
                ->typeSlowly('judul', 'Jalan berlubang parah (Dusk TC-ANON-01)', 80)
                ->select('kategori_id', (string) $kategori->id)
                ->typeSlowly('deskripsi_kondisi', 'Lubang besar di badan jalan membahayakan pengendara.', 60)
                ->step('Memilih wilayah Kecamatan Coblong dan Kelurahan Dago')
                ->select('#kecamatan_select', (string) $kecamatan->id)
                ->waitFor("#kelurahan_id option[value='{$kelurahan->id}']", 5)
                ->select('#kelurahan_id', (string) $kelurahan->id)
                ->typeSlowly('@patokan-lokasi', 'Jl. Buah Batu No. 45', 80)
                ->step('Mengunggah foto bukti kerusakan dan klik Kirim Laporan')
                ->attach('foto_bukti_sebelum', $fixtureFoto)
                ->click('@submit-btn')
                ->waitForText('berhasil dikirim', 10)
                ->assertSee('berhasil dikirim')
                ->assertSee('INFRA-')
                ->success('TC-ANON-01 SELESAI: Laporan anonim terkirim & nomor tiket terbit!');
        });
    }
}

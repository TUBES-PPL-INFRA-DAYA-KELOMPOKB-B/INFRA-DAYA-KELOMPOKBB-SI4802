<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class PBI23KomentarTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    public function test_tc23_01_02_komentar_interaktif_tanpa_reload_dan_validasi_kosong(): void
    {
        $warga = User::factory()->create([
            'role' => 'warga',
            'name' => 'Warga Komentar Uji',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => '32.73.97',
            'nama_kecamatan' => 'Kecamatan Uji Komentar',
        ]);
        $kelurahan = Kelurahan::first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273971001',
            'nama_kelurahan' => 'Kelurahan Uji Komentar',
        ]);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'deskripsi' => 'Kategori uji',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261201-9902',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji Komentar Browser',
            'deskripsi_kondisi' => 'Kondisi uji komentar.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'sedang',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($warga, $laporan) {
                $browser->maximize()
                    ->visualLogin($warga)
                    ->visit(route('warga.laporan.show', $laporan->id))
                    ->waitFor('@komentar-section')
                    ->click('@komentar-submit-btn')
                    ->waitForText('Komentar tidak boleh kosong.')
                    ->assertSeeIn('@komentar-error', 'Komentar tidak boleh kosong.')
                    ->typeSlowly('@komentar-input', 'Mohon segera ditindaklanjuti di depan pos ronda.', 80)
                    ->click('@komentar-submit-btn')
                    ->waitForText('Mohon segera ditindaklanjuti di depan pos ronda.')
                    ->assertSeeIn('@komentar-list', 'Warga Komentar Uji')
                    ->assertSeeIn('@komentar-list', 'Warga');
            });

            $this->assertDatabaseHas('komentar', [
                'laporan_id' => $laporan->id,
                'user_id' => $warga->id,
                'isi_komentar' => 'Mohon segera ditindaklanjuti di depan pos ronda.',
            ]);
        } finally {
            $laporan->delete();
        }
    }
}

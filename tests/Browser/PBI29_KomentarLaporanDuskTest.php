<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\KomentarLaporan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI29_KomentarLaporanDuskTest extends DuskTestCase
{
    protected function getSetupData(): array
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
            ?? KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Raya / Trotoar', 'bobot_prioritas' => 3]);

        $warga = User::where('email', 'warga@bandung.go.id')->first()
            ?? User::factory()->create(['name' => 'Warga Pelapor', 'email' => 'warga@bandung.go.id', 'role' => 'warga']);

        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['name' => 'Admin DSDABM', 'role' => 'admin']);

        return compact('kecamatan', 'kelurahan', 'kategori', 'warga', 'admin');
    }

    public function test_pbi29_01_tampil_percakapan_label_peran_dan_kirim_komentar_baru(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];
        $admin = $data['admin'];

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji Kolom Komentar Dusk PBI-29',
            'deskripsi_kondisi' => 'Saluran air tersumbat di depan gang.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        KomentarLaporan::create([
            'laporan_id' => $laporan->id,
            'user_id' => $admin->id,
            'isi_komentar' => 'Laporan sudah diverifikasi dan dijadwalkan untuk pengecekan.',
        ]);

        $pesanWarga = 'Terima kasih Pak, posisi tepat di depan rumah nomor 12.';

        $this->browse(function (Browser $browser) use ($warga, $laporan, $pesanWarga) {
            $browser->loginAs($warga)
                ->step('PBI29-01: Membuka detail laporan untuk melihat Percakapan laporan & Ketentuan diskusi')
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@percakapan-laporan', 5)
                ->assertSee('Percakapan laporan')
                ->assertSee('Ketentuan diskusi')
                ->assertSeeIn('@ketentuan-nomor-tiket', $laporan->nomor_tiket)
                ->assertSee('Admin DSDABM')
                ->assertSee('Laporan sudah diverifikasi dan dijadwalkan untuk pengecekan.')
                ->step('Mengisi formulir Tulis komentar dan menekan tombol Kirim komentar')
                ->type('@input-komentar', $pesanWarga)
                ->click('@btn-kirim-komentar')
                ->waitForText($pesanWarga, 10)
                ->assertSee('Warga Pelapor')
                ->assertSee($pesanWarga)
                ->success('PBI29-01 SELESAI: Komentar baru terkirim & tampil kronologis dengan label peran!');
        });
    }

    public function test_pbi29_02_laporan_dibatalkan_menutup_kolom_komentar_readonly(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji Komentar Ditutup Saat Dibatalkan',
            'deskripsi_kondisi' => 'Lampu jalan mati, namun sudah menyala kembali.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Sudah menyala kembali.',
            'prioritas' => 'rendah',
        ]);

        KomentarLaporan::create([
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'isi_komentar' => 'Riwayat pesan sebelum tiket dibatalkan.',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $laporan) {
            $browser->loginAs($warga)
                ->step('PBI29-02: Membuka tiket berstatus Dibatalkan (uji mode read-only kolom komentar)')
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@percakapan-laporan', 5)
                ->assertSee('Riwayat pesan sebelum tiket dibatalkan.')
                ->assertPresent('@komentar-closed-notice')
                ->assertSee('Kolom komentar telah ditutup')
                ->assertMissing('@input-komentar')
                ->assertMissing('@btn-kirim-komentar')
                ->success('PBI29-02 SELESAI: Kolom komentar ditutup (read-only) & riwayat lama tetap tampil!');
        });
    }
}


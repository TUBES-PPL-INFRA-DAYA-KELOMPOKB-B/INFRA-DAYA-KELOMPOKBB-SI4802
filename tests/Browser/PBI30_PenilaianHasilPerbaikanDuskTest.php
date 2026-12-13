<?php

namespace Tests\Browser;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI30_PenilaianHasilPerbaikanDuskTest extends DuskTestCase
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

        $petugas = User::where('role', 'petugas')->first()
            ?? User::factory()->create(['name' => 'Petugas Lapangan', 'role' => 'petugas']);

        return compact('kecamatan', 'kelurahan', 'kategori', 'warga', 'admin', 'petugas');
    }

    public function test_pbi30_01_warga_membuka_tiket_selesai_beri_penilaian_dan_form_terkunci_readonly(): void
    {
        $data = $this->getSetupData();
        $warga = $data['warga'];

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $data['kelurahan']->id,
            'kategori_id' => $data['kategori']->id,
            'judul' => 'Uji Penilaian Hasil Perbaikan PBI-30',
            'deskripsi_kondisi' => 'Perbaikan jalan berlubang di Simpang Dago.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/sample_after.jpg',
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'selesai_at' => now(),
        ]);

        $disposisi = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/2026/'.rand(1000, 9999),
            'laporan_id' => $laporan->id,
            'admin_id' => $data['admin']->id,
            'petugas_id' => $data['petugas']->id,
            'catatan_instruksi' => 'Segera kerjakan.',
            'tanggal_disposisi' => now()->subDays(1),
            'tenggat_waktu' => now()->addDays(2),
            'status_penugasan' => 'selesai',
        ]);

        HasilPerbaikan::create([
            'disposisi_id' => $disposisi->id,
            'petugas_id' => $data['petugas']->id,
            'foto_bukti_sesudah' => 'laporan/sesudah/sample_after.jpg',
            'catatan_perbaikan' => 'Aspal sudah diperbaiki rapi.',
            'tanggal_selesai' => now(),
        ]);

        $ulasanText = 'Perbaikan sangat memuaskan, aspal kembali rata dan aman dilalui.';

        $this->browse(function (Browser $browser) use ($warga, $laporan, $ulasanText) {
            $browser->loginAs($warga)
                ->step('PBI30-01: Membuka detail tiket berstatus Selesai dan klik Beri penilaian')
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@btn-beri-penilaian', 5)
                ->click('@btn-beri-penilaian')
                ->waitFor('@card-nilai-penanganan', 5)
                ->assertSee('Penilaian hasil perbaikan')
                ->assertSee('Nilai hasil penanganan')
                ->assertSee('Bukti penyelesaian')
                ->assertSeeIn('@penilaian-nomor-tiket', $laporan->nomor_tiket)
                ->assertPresent('@img-bukti-sesudah')
                ->step('Memilih rating 5 bintang, mengisi ulasan, dan mengirim penilaian')
                ->click('@rating-star-5')
                ->type('@input-ulasan', $ulasanText)
                ->click('@btn-kirim-penilaian')
                ->waitFor('@penilaian-readonly', 10)
                ->assertSee('Penilaian telah dikirim (Mode Baca)')
                ->assertSee('5 dari 5 Bintang')
                ->assertSee($ulasanText)
                ->assertMissing('@btn-kirim-penilaian')
                ->success('PBI30-01 SELESAI: Penilaian terkirim & formulir terkunci mode baca (read-only)!');
        });
    }
}


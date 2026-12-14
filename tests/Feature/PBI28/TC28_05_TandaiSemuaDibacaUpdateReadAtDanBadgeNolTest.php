<?php

namespace Tests\Feature\PBI28;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC28_05_TandaiSemuaDibacaUpdateReadAtDanBadgeNolTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc28_05_tandai_semua_dibaca_mengupdate_3_notifikasi_menjadi_terbaca_dan_counter_0(): void
    {
        $warga = User::factory()->create(['email' => 'warga1@bandung.test', 'role' => 'warga']);
        $wargaLain = User::factory()->create(['role' => 'warga']);

        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Aspal Berlubang Simpang Dago',
            'deskripsi_kondisi' => 'Lubang cukup dalam.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            Notifikasi::create([
                'user_id' => $warga->id,
                'laporan_id' => $laporan->id,
                'nomor_tiket' => $laporan->nomor_tiket,
                'judul' => "Pembaruan Status #{$i}",
                'pesan' => "Info progres ke-{$i} untuk tiket {$laporan->nomor_tiket}.",
                'status_laporan' => 'diproses',
                'read_at' => null,
            ]);
        }

        $laporanLain = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $wargaLain->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Laporan Warga Lain',
            'deskripsi_kondisi' => 'Deskripsi.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);
        $laporanLain->update(['status' => 'diproses']);

        $this->assertEquals(3, Notifikasi::forUser($warga->id)->unread()->count());

        $response = $this->actingAs($warga)->post(route('warga.notifikasi.read-all'));

        $response->assertRedirect(route('warga.notifikasi.index'))
            ->assertSessionHas('success');

        $this->assertEquals(0, Notifikasi::forUser($warga->id)->unread()->count());
        $this->assertEquals(1, Notifikasi::forUser($wargaLain->id)->unread()->count());
    }
}


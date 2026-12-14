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

class TC28_04_KlikItemNotifikasiMengisiReadAtDanRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc28_04_klik_item_notifikasi_mengisi_read_at_dan_redirect_ke_detail_laporan(): void
    {
        $warga = User::factory()->create(['email' => 'warga1@bandung.test', 'role' => 'warga']);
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
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'tinggi',
        ]);

        $laporan->update(['status' => 'diproses']);
        $notifikasi = Notifikasi::where('user_id', $warga->id)->firstOrFail();
        $this->assertNull($notifikasi->read_at);

        $response = $this->actingAs($warga)->post(route('warga.notifikasi.read', $notifikasi->id));

        $response->assertRedirect(route('warga.laporan.show', $laporan->id));
        $this->assertNotNull($notifikasi->fresh()->read_at);
    }
}


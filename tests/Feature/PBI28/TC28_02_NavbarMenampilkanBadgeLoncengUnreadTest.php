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

class TC28_02_NavbarMenampilkanBadgeLoncengUnreadTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc28_02_navbar_menampilkan_badge_angka_1_saat_ada_1_notifikasi_belum_dibaca(): void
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
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        // 1 NOTIF_UNREAD
        Notifikasi::create([
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Laporan diverifikasi',
            'pesan' => "Laporan {$laporan->nomor_tiket} telah diverifikasi.",
            'status_laporan' => 'diproses',
            'read_at' => null,
        ]);

        // 1 NOTIF_READ
        Notifikasi::create([
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Notifikasi lama',
            'pesan' => 'Sudah dibaca sebelumnya.',
            'status_laporan' => 'menunggu_verifikasi',
            'read_at' => '2026-11-02 10:00:00',
        ]);

        $response = $this->actingAs($warga)->get(route('warga.laporan.saya'));

        $response->assertStatus(200)
            ->assertSee('dusk="notif-bell"', false)
            ->assertSee('dusk="notif-badge"', false)
            ->assertSee('1');
    }
}


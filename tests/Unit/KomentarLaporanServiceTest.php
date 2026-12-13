<?php

namespace Tests\Unit;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\KomentarLaporan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\KomentarLaporanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KomentarLaporanServiceTest extends TestCase
{
    use RefreshDatabase;

    protected KomentarLaporanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(KomentarLaporanService::class);
    }

    protected function createLaporan(User $warga, string $status = 'menunggu_verifikasi'): LaporanKerusakan
    {
        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Jalan Berlubang',
            'deskripsi_kondisi' => 'Lubang dalam di persimpangan.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
        ]);
    }

    public function test_service_menyimpan_dan_mengurutkan_komentar_secara_kronologis(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $laporan = $this->createLaporan($warga, 'diproses');

        $k1 = KomentarLaporan::create([
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'isi_komentar' => 'Komentar pertama dari warga.',
            'created_at' => now()->subMinutes(10),
        ]);

        $k2 = $this->service->storeKomentar($laporan, $admin, 'Komentar kedua dari admin.');

        $hasil = $this->service->getKomentarKronologis($laporan);
        $this->assertCount(2, $hasil);
        $this->assertEquals($k1->id, $hasil->first()->id);
        $this->assertEquals($k2->id, $hasil->last()->id);
    }

    public function test_service_menolak_komentar_pada_laporan_dibatalkan(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'dibatalkan');

        $this->expectException(AuthorizationException::class);
        $this->service->storeKomentar($laporan, $warga, 'Tidak boleh masuk.');
    }
}


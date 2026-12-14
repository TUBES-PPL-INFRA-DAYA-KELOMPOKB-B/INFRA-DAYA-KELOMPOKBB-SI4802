<?php

namespace Tests\Unit;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\UmpanBalikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PenilaianUmpanBalikServiceTest extends TestCase
{
    use RefreshDatabase;

    protected UmpanBalikService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(UmpanBalikService::class);
    }

    protected function createLaporan(User $warga, string $status = 'selesai'): LaporanKerusakan
    {
        $kec = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]
        );

        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Jalan Berlubang Selesai Diperbaiki',
            'deskripsi_kondisi' => 'Aspal sudah ditambal.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'status' => $status,
            'prioritas' => 'tinggi',
            'selesai_at' => $status === 'selesai' ? now() : null,
        ]);
    }

    public function test_service_menyimpan_penilaian_dan_menolak_pengiriman_ganda(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'selesai');

        $umpanBalik = $this->service->simpanPenilaian($laporan, $warga, [
            'rating' => 5,
            'ulasan' => 'Hasil perbaikan sangat rapi dan cepat.',
        ]);

        $this->assertDatabaseHas('umpan_balik', [
            'id' => $umpanBalik->id,
            'laporan_id' => $laporan->id,
            'warga_id' => $warga->id,
            'rating' => 5,
            'ulasan' => 'Hasil perbaikan sangat rapi dan cepat.',
        ]);

        $this->expectException(ValidationException::class);
        $this->service->simpanPenilaian($laporan, $warga, [
            'rating' => 4,
            'ulasan' => 'Tidak boleh kirim dua kali.',
        ]);
    }

    public function test_service_menolak_penilaian_jika_status_belum_selesai(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createLaporan($warga, 'diproses');

        $this->expectException(ValidationException::class);
        $this->service->simpanPenilaian($laporan, $warga, [
            'rating' => 5,
            'ulasan' => 'Belum selesai.',
        ]);
    }
}


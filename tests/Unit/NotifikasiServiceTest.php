<?php

namespace Tests\Unit;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NotifikasiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(NotifikasiService::class);
    }

    protected function createSampleLaporan(User $warga): LaporanKerusakan
    {
        $kec = Kecamatan::create(['nama_kecamatan' => 'Coblong', 'kode_kecamatan' => '32.73.06']);
        $kel = Kelurahan::create(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kec->id, 'kode_kelurahan' => '32.73.06.1001']);
        $kat = KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya', 'bobot_prioritas' => 3, 'tingkat_keparahan_default' => 'tinggi', 'is_active' => true]);

        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.rand(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kel->id,
            'kategori_id' => $kat->id,
            'judul' => 'Jalan Rusak Berat',
            'deskripsi_kondisi' => 'Lubang besar di tengah jalan.',
            'latitude' => -6.8854,
            'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'laporan/sebelum/test.jpg',
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'tinggi',
        ]);
    }

    public function test_service_menghitung_jumlah_belum_dibaca_dan_tandai_dibaca(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createSampleLaporan($warga);

        $n1 = $this->service->createForLaporan($laporan, 'Laporan diverifikasi', "Tiket {$laporan->nomor_tiket} diverifikasi.", 'diproses');
        $n2 = $this->service->createForLaporan($laporan, 'Disposisi diterbitkan', "Tiket {$laporan->nomor_tiket} didisposisikan.", 'disposisi');

        $this->assertEquals(2, $this->service->getUnreadCount($warga->id));

        $this->service->markAsRead($n1);
        $this->assertNotNull($n1->fresh()->read_at);
        $this->assertEquals(1, $this->service->getUnreadCount($warga->id));

        $updated = $this->service->markAllAsRead($warga->id);
        $this->assertEquals(1, $updated);
        $this->assertEquals(0, $this->service->getUnreadCount($warga->id));
        $this->assertNotNull($n2->fresh()->read_at);
    }

    public function test_service_mengembalikan_notifikasi_terbaru_di_atas(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $laporan = $this->createSampleLaporan($warga);

        $lama = Notifikasi::create([
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Laporan diverifikasi',
            'pesan' => 'Lama',
            'created_at' => now()->subHours(2),
        ]);

        $baru = Notifikasi::create([
            'user_id' => $warga->id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => 'Perbaikan selesai',
            'pesan' => 'Baru',
            'created_at' => now(),
        ]);

        $list = $this->service->getNotificationsForUser($warga->id);
        $this->assertEquals($baru->id, $list->first()->id);
        $this->assertEquals($lama->id, $list->last()->id);
    }
}


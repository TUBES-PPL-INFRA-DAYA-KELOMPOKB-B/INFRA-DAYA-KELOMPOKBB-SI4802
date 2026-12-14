<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi24UmpanBalikTest extends TestCase
{
    use RefreshDatabase;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => '32.73.10',
            'nama_kecamatan' => 'Coblong',
        ]);

        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273101001',
            'nama_kelurahan' => 'Dago',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);
    }

    private function createLaporan(User $warga, string $status = 'selesai', string $tiket = 'INFRA-20261213-0001'): LaporanKerusakan
    {
        return LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Jalan Berlubang di Dago',
            'deskripsi_kondisi' => 'Lubang jalan membahayakan pengendara.',
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
            'foto_bukti_sesudah' => $status === 'selesai' ? 'laporan/sesudah/after.jpg' : null,
            'status' => $status,
            'prioritas' => 'sedang',
            'selesai_at' => $status === 'selesai' ? now() : null,
        ]);
    }

    public function test_tc24_01_warga_pelapor_dapat_memberi_rating_dan_ulasan_pada_laporan_selesai(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga, 'selesai');

        $response = $this->actingAs($warga)->post(route('warga.laporan.umpan-balik', $laporan->id), [
            'skor_rating' => 5,
            'ulasan' => 'Perbaikan jalan cepat dan rapi, terima kasih!',
        ]);

        $response->assertRedirect(route('warga.laporan.show', $laporan->id));
        $response->assertSessionHas('umpan_balik_success', 'Terima kasih atas penilaian Anda terhadap pelayanan kami!');

        $this->assertDatabaseHas('umpan_balik', [
            'laporan_id' => $laporan->id,
            'warga_id' => $warga->id,
            'skor_rating' => 5,
            'ulasan' => 'Perbaikan jalan cepat dan rapi, terima kasih!',
        ]);

        $showResponse = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));
        $showResponse->assertOk();
        $showResponse->assertSee('Sudah Dinilai');
        $showResponse->assertSee('5 dari 5 Bintang');
        $showResponse->assertSee('Perbaikan jalan cepat dan rapi, terima kasih!');
        $showResponse->assertDontSee('Kirim Penilaian');
    }

    public function test_tc24_02_validasi_skor_rating_wajib_integer_1_sampai_5(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga, 'selesai');

        $emptyResponse = $this->actingAs($warga)->post(route('warga.laporan.umpan-balik', $laporan->id), [
            'ulasan' => 'Baik',
        ]);
        $emptyResponse->assertSessionHasErrors(['skor_rating' => 'Skor rating wajib diisi']);

        $outOfRangeResponse = $this->actingAs($warga)->post(route('warga.laporan.umpan-balik', $laporan->id), [
            'skor_rating' => 6,
            'ulasan' => 'Terlalu tinggi',
        ]);
        $outOfRangeResponse->assertSessionHasErrors(['skor_rating']);

        $this->assertDatabaseCount('umpan_balik', 0);
    }

    public function test_ac24_04_ulasan_opsional_dan_disanitasi_dari_xss(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga, 'selesai');

        $this->actingAs($warga)->post(route('warga.laporan.umpan-balik', $laporan->id), [
            'skor_rating' => 4,
            'ulasan' => '<script>alert("xss")</script>Bagus sekali',
        ])->assertRedirect();

        $this->assertDatabaseHas('umpan_balik', [
            'laporan_id' => $laporan->id,
            'skor_rating' => 4,
            'ulasan' => 'alert("xss")Bagus sekali',
        ]);
    }

    public function test_tc24_04_ditolak_jika_status_laporan_bukan_selesai(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporanPending = $this->createLaporan($warga, 'menunggu_verifikasi', 'INFRA-20261213-0501');

        $this->actingAs($warga)
            ->get(route('warga.laporan.show', $laporanPending->id))
            ->assertOk()
            ->assertDontSee('Kirim Penilaian');

        $this->actingAs($warga)
            ->post(route('warga.laporan.umpan-balik', $laporanPending->id), [
                'skor_rating' => 5,
                'ulasan' => 'Belum selesai',
            ])
            ->assertSessionHasErrors(['status']);

        $this->assertDatabaseCount('umpan_balik', 0);
    }

    public function test_tc24_03_single_submission_guard_dan_unique_constraint_database(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga, 'selesai', 'INFRA-20261213-0503');

        UmpanBalik::create([
            'laporan_id' => $laporan->id,
            'warga_id' => $warga->id,
            'skor_rating' => 5,
            'ulasan' => 'Sudah dinilai pertama',
        ]);

        $this->actingAs($warga)
            ->post(route('warga.laporan.umpan-balik', $laporan->id), [
                'skor_rating' => 4,
                'ulasan' => 'Mencoba kirim ulang',
            ])
            ->assertSessionHasErrors(['rating']);

        $this->assertEquals(1, UmpanBalik::where('laporan_id', $laporan->id)->count());

        $this->expectException(QueryException::class);
        UmpanBalik::create([
            'laporan_id' => $laporan->id,
            'warga_id' => $warga->id,
            'skor_rating' => 3,
        ]);
    }

    public function test_ac24_02_akun_selain_pelapor_ditolak_dan_fk_cascade_valid(): void
    {
        $pelapor = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $wargaLain = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($pelapor, 'selesai');

        $this->actingAs($wargaLain)
            ->post(route('warga.laporan.umpan-balik', $laporan->id), [
                'skor_rating' => 5,
                'ulasan' => 'Bukan pemilik laporan',
            ])
            ->assertForbidden();

        $umpan = UmpanBalik::create([
            'laporan_id' => $laporan->id,
            'warga_id' => $pelapor->id,
            'skor_rating' => 5,
        ]);

        $laporan->delete();
        $this->assertDatabaseMissing('umpan_balik', ['id' => $umpan->id]);
    }
}

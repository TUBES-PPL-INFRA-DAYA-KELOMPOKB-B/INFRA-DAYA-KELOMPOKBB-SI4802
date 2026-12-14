<?php

namespace Tests\Feature;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Komentar;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KomentarTest extends TestCase
{
    use RefreshDatabase;

    private Kelurahan $kelurahan;

    private KategoriInfrastruktur $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => '32.73.02',
            'nama_kecamatan' => 'Bandung Wetan',
        ]);

        $this->kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => '3273021001',
            'nama_kelurahan' => 'Citarum',
        ]);

        $this->kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Drainase Tersumbat',
            'deskripsi' => 'Saluran air tersumbat',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);
    }

    private function createLaporan(User $warga, string $status = 'diproses'): LaporanKerusakan
    {
        return LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261201-0100',
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Drainase Meluap di Jalan Riau',
            'deskripsi_kondisi' => 'Air meluap saat hujan deras.',
            'latitude' => -6.90500000,
            'longitude' => 107.61500000,
            'foto_bukti_sebelum' => 'laporan/sebelum/drainase.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
        ]);
    }

    public function test_tc23_01_ac23_01_ac23_04_pihak_berwenang_dapat_mengirim_dan_melihat_komentar(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'name' => 'Budi Warga', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Sari Admin', 'is_active' => true]);
        $petugas = User::factory()->create(['role' => 'petugas', 'name' => 'Andi Petugas', 'is_active' => true]);

        $laporan = $this->createLaporan($warga);

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT-20261201-0100',
            'laporan_id' => $laporan->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => now(),
            'catatan_instruksi' => 'Periksa gorong-gorong.',
            'status_penugasan' => 'ditugaskan',
        ]);

        $this->actingAs($warga)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Lokasinya dekat perempatan.'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Baik, tim segera meluncur.'])
            ->assertRedirect();

        $this->actingAs($petugas)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Kami sudah tiba di lokasi.'])
            ->assertRedirect();

        $this->assertDatabaseHas('komentar', [
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'isi_komentar' => 'Lokasinya dekat perempatan.',
        ]);
        $this->assertDatabaseHas('komentar', [
            'laporan_id' => $laporan->id,
            'user_id' => $admin->id,
            'isi_komentar' => 'Baik, tim segera meluncur.',
        ]);
        $this->assertDatabaseHas('komentar', [
            'laporan_id' => $laporan->id,
            'user_id' => $petugas->id,
            'isi_komentar' => 'Kami sudah tiba di lokasi.',
        ]);

        $this->actingAs($warga)
            ->get(route('warga.laporan.show', $laporan->id))
            ->assertOk()
            ->assertSee('Lokasinya dekat perempatan.')
            ->assertSee('Baik, tim segera meluncur.')
            ->assertSee('Kami sudah tiba di lokasi.');
    }

    public function test_tc23_02_ac23_03_komentar_kosong_dan_hanya_spasi_ditolak(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga);

        $this->actingAs($warga)
            ->postJson(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['isi_komentar']);

        $this->actingAs($warga)
            ->postJson(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => '     '])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['isi_komentar']);

        $this->assertDatabaseCount('komentar', 0);
    }

    public function test_tc23_03_ac23_02_pengguna_tidak_berwenang_ditolak_403(): void
    {
        $pembuat = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $wargaLain = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $petugasLain = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
        $pimpinan = User::factory()->create(['role' => 'pimpinan', 'is_active' => true]);

        $laporan = $this->createLaporan($pembuat);

        $this->actingAs($wargaLain)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Coba menyusup'])
            ->assertForbidden();

        $this->actingAs($petugasLain)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Petugas tidak ditugaskan'])
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => 'Pimpinan ditolak default'])
            ->assertForbidden();

        $this->assertDatabaseCount('komentar', 0);
    }

    public function test_tc23_04_ac23_07_sanitasi_xss_script_tidak_dieksekusi(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga);
        $xssPayload = "<script>alert('hack')</script>";

        $this->actingAs($warga)
            ->post(route('laporan.komentar.store', $laporan->id), ['isi_komentar' => $xssPayload])
            ->assertRedirect();

        $response = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));

        $response->assertOk();
        $response->assertDontSee($xssPayload, false);
        $response->assertSee("&lt;script&gt;alert(&#039;hack&#039;)&lt;/script&gt;", false);
    }

    public function test_fr23_05_ac23_05_dan_fr23_06_ac23_06_urutan_kronologis_dan_lencana_peran(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'name' => 'Rina Pelapor', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Dedi Admin', 'is_active' => true]);
        $laporan = $this->createLaporan($warga);

        $k1 = Komentar::create([
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'isi_komentar' => 'Komentar Pertama',
        ]);
        $k1->forceFill(['created_at' => now()->subMinutes(10)])->saveQuietly();

        $k2 = Komentar::create([
            'laporan_id' => $laporan->id,
            'user_id' => $admin->id,
            'isi_komentar' => 'Komentar Kedua',
        ]);
        $k2->forceFill(['created_at' => now()->subMinutes(1)])->saveQuietly();

        $response = $this->actingAs($warga)->get(route('warga.laporan.show', $laporan->id));

        $response->assertOk();
        $response->assertSeeInOrder(['Komentar Pertama', 'Komentar Kedua']);
        $response->assertSee('Rina Pelapor');
        $response->assertSee('Dedi Admin');
        $response->assertSee('Warga');
        $response->assertSee('Admin');
    }

    public function test_fr23_08_respon_json_ajax_tanpa_reload_penuh(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'name' => 'Warga Ajax', 'is_active' => true]);
        $laporan = $this->createLaporan($warga);

        $response = $this->actingAs($warga)->postJson(route('laporan.komentar.store', $laporan->id), [
            'isi_komentar' => 'Update via fetch tanpa reload.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('komentar.user_name', 'Warga Ajax')
            ->assertJsonPath('komentar.role_label', 'Warga')
            ->assertJsonPath('komentar.isi_komentar', 'Update via fetch tanpa reload.');
    }

    public function test_integritas_foreign_key_komentar_cascade_delete(): void
    {
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $laporan = $this->createLaporan($warga);

        $komentar = Komentar::create([
            'laporan_id' => $laporan->id,
            'user_id' => $warga->id,
            'isi_komentar' => 'Komentar uji cascade.',
        ]);

        $laporan->delete();

        $this->assertDatabaseMissing('komentar', ['id' => $komentar->id]);
    }
}

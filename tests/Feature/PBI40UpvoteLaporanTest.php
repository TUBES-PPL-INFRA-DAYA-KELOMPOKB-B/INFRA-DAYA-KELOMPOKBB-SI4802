<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\Upvote;
use App\Models\User;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian Fitur PBI-40: Upvote Laporan Warga.
 * Mengacu pada PRD INFRA-DAYA PBI-40 (FR-40-01 s/d FR-40-06 & AC-40-01 s/d AC-40-07).
 */
class PBI40UpvoteLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $pelapor;

    private User $wargaB;

    private User $wargaC;

    private User $admin;

    private User $petugas;

    private LaporanKerusakan $laporanAktif;

    private LaporanKerusakan $laporanSelesai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pelapor = User::factory()->create(['role' => 'warga', 'is_active' => true, 'name' => 'Pelapor A']);
        $this->wargaB = User::factory()->create(['role' => 'warga', 'is_active' => true, 'name' => 'Warga B']);
        $this->wargaC = User::factory()->create(['role' => 'warga', 'is_active' => true, 'name' => 'Warga C']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);

        $kecamatan = Kecamatan::create(['kode_kecamatan' => 'BDG-40', 'nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-40-01',
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan fisik jalan raya',
            'bobot_prioritas' => 3,
        ]);

        $this->laporanAktif = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261201-0001',
            'warga_id' => $this->pelapor->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Lubang Besar Jalan Ir. H. Djuanda',
            'deskripsi_kondisi' => 'Aspal amblas berdiameter 1 meter membahayakan pengendara.',
            'latitude' => -6.8850,
            'longitude' => 107.6130,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample1.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        $this->laporanSelesai = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-20261201-0002',
            'warga_id' => $this->pelapor->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Drainase Tersumbat Dago Atas',
            'deskripsi_kondisi' => 'Drainase penuh sampah dan lumpur.',
            'latitude' => -6.8750,
            'longitude' => 107.6190,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample2.jpg',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => now(),
        ]);
    }

    /**
     * Validasi skema tabel, foreign key, dan relasi model Eloquent.
     */
    public function test_database_schema_and_model_relationships_are_valid(): void
    {
        $this->assertTrue(Schema::hasTable('upvotes'));
        $this->assertTrue(Schema::hasColumns('upvotes', ['id', 'laporan_id', 'warga_id', 'created_at', 'updated_at']));

        $upvote = Upvote::create([
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);

        $this->assertEquals($this->laporanAktif->id, $upvote->laporan->id);
        $this->assertEquals($this->wargaB->id, $upvote->warga->id);
        $this->assertCount(1, $this->laporanAktif->upvotes);
        $this->assertCount(1, $this->wargaB->upvotes);
    }

    /**
     * Validasi unique constraint database mencegah duplikasi langsung pada tingkat DB.
     */
    public function test_database_unique_constraint_prevents_duplicate_upvote(): void
    {
        Upvote::create([
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);

        $this->expectException(QueryException::class);

        Upvote::create([
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);
    }

    /**
     * AC-40-01: Warga yang telah login dapat melihat jumlah upvote pada daftar dan detail laporan.
     */
    public function test_logged_in_warga_can_view_upvote_count_on_list_and_detail(): void
    {
        Upvote::create(['laporan_id' => $this->laporanAktif->id, 'warga_id' => $this->wargaC->id]);

        $indexResponse = $this->actingAs($this->wargaB)->get(route('laporan.publik.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Lubang Besar Jalan Ir. H. Djuanda');
        $indexResponse->assertSee('dusk="upvote-count-'.$this->laporanAktif->id.'"', false);

        $detailResponse = $this->actingAs($this->wargaB)->get(route('laporan.publik.show', $this->laporanAktif->id));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Dukungan Warga (Upvote)');
        $detailResponse->assertSee('dusk="upvote-count-'.$this->laporanAktif->id.'"', false);

        // Pelapor juga dapat melihat jumlah upvote pada halaman "Laporan Saya"
        $ownListResponse = $this->actingAs($this->pelapor)->get(route('warga.laporan.saya'));
        $ownListResponse->assertOk();
        $ownListResponse->assertSee('dusk="upvote-count-'.$this->laporanAktif->id.'"', false);
    }

    /**
     * AC-40-02 & AC-40-04: Warga berhasil memberikan upvote dan jumlah bertambah satu.
     */
    public function test_warga_can_upvote_available_report_and_count_increments_by_one(): void
    {
        $response = $this->actingAs($this->wargaB)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'upvoted' => true,
                'upvotes_count' => 1,
            ]);

        $this->assertDatabaseHas('upvotes', [
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);
        $this->assertEquals(1, $this->laporanAktif->upvotes()->count());
    }

    /**
     * AC-40-03: Satu pengguna tidak dapat memberikan lebih dari satu upvote aktif pada laporan yang sama.
     */
    public function test_prevents_duplicate_upvote_from_same_user(): void
    {
        $this->actingAs($this->wargaB)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id))
            ->assertOk();

        // Upvote kedua oleh warga yang sama harus ditolak (409 Conflict)
        $secondResponse = $this->actingAs($this->wargaB)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id));

        $secondResponse->assertStatus(409)
            ->assertJson([
                'success' => false,
                'already_upvoted' => true,
                'upvotes_count' => 1,
            ]);

        $this->assertEquals(1, Upvote::where('laporan_id', $this->laporanAktif->id)->where('warga_id', $this->wargaB->id)->count());
    }

    /**
     * Dua warga berbeda dapat memberikan upvote pada laporan yang sama.
     */
    public function test_two_different_warga_can_upvote_same_report(): void
    {
        $this->actingAs($this->wargaB)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id))
            ->assertOk()
            ->assertJson(['upvotes_count' => 1]);

        $this->actingAs($this->wargaC)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id))
            ->assertOk()
            ->assertJson(['upvotes_count' => 2]);

        $this->assertEquals(2, $this->laporanAktif->upvotes()->count());
    }

    /**
     * AC-40-06: Pengguna yang belum login tidak dapat mengirimkan upvote.
     */
    public function test_guest_cannot_submit_upvote(): void
    {
        $jsonResponse = $this->postJson(route('laporan.upvote.store', $this->laporanAktif->id));
        $jsonResponse->assertStatus(401);

        $webResponse = $this->post(route('laporan.upvote.store', $this->laporanAktif->id));
        $webResponse->assertRedirect(route('login'));

        $this->assertEquals(0, $this->laporanAktif->upvotes()->count());
    }

    /**
     * Role non-warga (Admin / Petugas) ditolak memberikan upvote (Guardrail #9 & PRD Bagian 6).
     */
    public function test_non_warga_roles_cannot_submit_upvote(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id))
            ->assertStatus(403);

        $this->actingAs($this->petugas)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id))
            ->assertStatus(403);

        $this->assertEquals(0, $this->laporanAktif->upvotes()->count());
    }

    /**
     * Laporan yang tidak ditemukan tidak dapat menerima upvote.
     */
    public function test_nonexistent_report_cannot_receive_upvote(): void
    {
        $response = $this->actingAs($this->wargaB)
            ->postJson(route('laporan.upvote.store', 999999));

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    /**
     * AC-40-05: Pembatalan upvote mengurangi jumlah upvote sebesar satu.
     */
    public function test_warga_can_cancel_upvote_and_count_decrements_by_one(): void
    {
        Upvote::create([
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);
        Upvote::create([
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaC->id,
        ]);

        $response = $this->actingAs($this->wargaB)
            ->deleteJson(route('laporan.upvote.destroy', $this->laporanAktif->id));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'upvoted' => false,
                'upvotes_count' => 1,
            ]);

        $this->assertDatabaseMissing('upvotes', [
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);
        $this->assertEquals(1, $this->laporanAktif->upvotes()->count());
    }

    /**
     * Pembatalan upvote ditolak jika konfigurasi pembatalan dinonaktifkan.
     */
    public function test_cancel_upvote_is_rejected_when_disabled_by_config(): void
    {
        config(['infradaya.upvote.allow_cancel' => false]);

        Upvote::create([
            'laporan_id' => $this->laporanAktif->id,
            'warga_id' => $this->wargaB->id,
        ]);

        $response = $this->actingAs($this->wargaB)
            ->deleteJson(route('laporan.upvote.destroy', $this->laporanAktif->id));

        $response->assertStatus(403);
        $this->assertEquals(1, $this->laporanAktif->upvotes()->count());
    }

    /**
     * Guardrail #11: Kebijakan default menolak self-upvote dan laporan berstatus selesai/ditolak.
     */
    public function test_self_upvote_and_closed_report_upvote_are_rejected_by_default_policy(): void
    {
        // Pelapor mencoba upvote laporan miliknya sendiri
        $selfResponse = $this->actingAs($this->pelapor)
            ->postJson(route('laporan.upvote.store', $this->laporanAktif->id));

        $selfResponse->assertStatus(422)
            ->assertJson(['success' => false, 'upvotes_count' => 0]);

        // Warga mencoba upvote laporan berstatus selesai
        $closedResponse = $this->actingAs($this->wargaB)
            ->postJson(route('laporan.upvote.store', $this->laporanSelesai->id));

        $closedResponse->assertStatus(422)
            ->assertJson(['success' => false, 'upvotes_count' => 0]);

        $this->assertEquals(0, Upvote::count());
    }

    /**
     * AC-40-07: Kegagalan penyimpanan tidak mengubah jumlah upvote secara tidak konsisten (rollback atomik).
     */
    public function test_storage_failure_rolls_back_and_keeps_upvote_count_consistent(): void
    {
        // Simulasikan kegagalan penyimpanan pada model Upvote
        Upvote::creating(function () {
            throw new Exception('Simulasi kegagalan disk/database saat menyimpan upvote.');
        });

        try {
            $response = $this->actingAs($this->wargaB)
                ->postJson(route('laporan.upvote.store', $this->laporanAktif->id));

            $response->assertStatus(500)
                ->assertJson([
                    'success' => false,
                    'upvotes_count' => 0,
                ]);
        } finally {
            Upvote::flushEventListeners();
        }

        $this->assertEquals(0, Upvote::where('laporan_id', $this->laporanAktif->id)->count());
    }
}

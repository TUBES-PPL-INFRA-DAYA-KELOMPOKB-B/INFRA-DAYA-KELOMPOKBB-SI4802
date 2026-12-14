<?php

namespace Tests\Feature;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use App\Services\KategoriService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi33AturStandarTargetWaktuTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pimpinan;

    private User $petugas;

    private User $warga;

    private KategoriInfrastruktur $kategoriJalan;

    private KategoriInfrastruktur $kategoriDrainase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin DSDABM',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->pimpinan = User::factory()->create([
            'name' => 'Kepala Dinas',
            'role' => 'pimpinan',
            'is_active' => true,
        ]);
        $this->petugas = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
        $this->warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);

        $this->kategoriJalan = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan',
            'tingkat_keparahan_default' => 'tinggi',
            'bobot_prioritas' => 3,
        ]);

        $this->kategoriDrainase = KategoriInfrastruktur::create([
            'nama_kategori' => 'Saluran Drainase',
            'deskripsi' => 'Kerusakan drainase',
            'tingkat_keparahan_default' => 'sedang',
            'bobot_prioritas' => 2,
        ]);

        SlaStandar::create([
            'kategori_id' => $this->kategoriJalan->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 168,
            'updated_by' => null,
        ]);

        SlaStandar::create([
            'kategori_id' => $this->kategoriDrainase->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 168,
            'updated_by' => null,
        ]);
    }

    // =========================================================================
    // KF-33.1 & KF-33.3: HALAMAN TARGET & KATEGORI BARU OTOMATIS TARGET DEFAULT
    // =========================================================================

    public function test_admin_melihat_seluruh_kategori_dan_kategori_baru_memperoleh_target_default(): void
    {
        // Kategori baru dibuat lewat KategoriService (PBI-10) -> otomatis dapat sla_standar default (24 / 168)
        $kategoriBaru = app(KategoriService::class)->createKategori([
            'nama_kategori' => 'Jembatan Penyeberangan',
            'deskripsi' => 'JPO dan pagar pengaman',
            'tingkat_keparahan_default' => 'kritis',
        ]);

        $this->assertDatabaseHas('sla_standar', [
            'kategori_id' => $kategoriBaru->id,
            'target_respon_jam' => SlaStandar::DEFAULT_TARGET_RESPON_JAM,
            'target_selesai_jam' => SlaStandar::DEFAULT_TARGET_SELESAI_JAM,
        ]);

        $response = $this->actingAs($this->admin)->get(route('sla.standar.index'));
        $response->assertOk();
        $response->assertViewIs('pimpinan.sla.standar');
        $response->assertSee('Jalan Raya / Trotoar');
        $response->assertSee('Saluran Drainase');
        $response->assertSee('Jembatan Penyeberangan');
        $response->assertSee('Simpan Standar Target');
    }

    // =========================================================================
    // T-33.1 & KF-33.4: ADMIN MENGUBAH TARGET VALID -> TERSIMPAN & UPDATED_BY TERCATAT
    // =========================================================================

    public function test_t33_1_admin_mengubah_target_kategori_valid_tersimpan_dan_mencatat_pengubah(): void
    {
        $response = $this->actingAs($this->admin)
            ->put(route('sla.standar.update'), [
                'standar' => [
                    $this->kategoriJalan->id => [
                        'target_respon_jam' => 12,
                        'target_selesai_jam' => 72,
                    ],
                    $this->kategoriDrainase->id => [
                        'target_respon_jam' => 6,
                        'target_selesai_jam' => 48,
                    ],
                ],
            ]);

        $response->assertRedirect(route('sla.standar.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sla_standar', [
            'kategori_id' => $this->kategoriJalan->id,
            'target_respon_jam' => 12,
            'target_selesai_jam' => 72,
            'updated_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('sla_standar', [
            'kategori_id' => $this->kategoriDrainase->id,
            'target_respon_jam' => 6,
            'target_selesai_jam' => 48,
            'updated_by' => $this->admin->id,
        ]);

        $show = $this->actingAs($this->admin)->get(route('sla.standar.index'));
        $show->assertSee('Admin DSDABM');
    }

    // =========================================================================
    // T-33.2: TARGET PENYELESAIAN < TARGET RESPONS -> DITOLAK VALIDASI
    // =========================================================================

    public function test_t33_2_target_penyelesaian_lebih_kecil_dari_target_respons_ditolak(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('sla.standar.index'))
            ->put(route('sla.standar.update'), [
                'standar' => [
                    $this->kategoriJalan->id => [
                        'target_respon_jam' => 48,
                        'target_selesai_jam' => 24,
                    ],
                ],
            ]);

        $response->assertRedirect(route('sla.standar.index'));
        $response->assertSessionHasErrors("standar.{$this->kategoriJalan->id}.target_selesai_jam");

        // Nilai lama tetap terjaga
        $this->assertDatabaseHas('sla_standar', [
            'kategori_id' => $this->kategoriJalan->id,
            'target_respon_jam' => 24,
            'target_selesai_jam' => 168,
        ]);
    }

    // =========================================================================
    // T-33.3: NILAI KOSONG, NOL, NEGATIF, BUKAN ANGKA, ATAU MELEBIHI BATAS -> DITOLAK
    // =========================================================================

    public function test_t33_3_nilai_kosong_nol_negatif_bukan_angka_atau_melebihi_batas_ditolak(): void
    {
        $invalidPayloads = [
            ['target_respon_jam' => '', 'target_selesai_jam' => ''],
            ['target_respon_jam' => 0, 'target_selesai_jam' => 24],
            ['target_respon_jam' => -5, 'target_selesai_jam' => -1],
            ['target_respon_jam' => 'abc', 'target_selesai_jam' => 'xyz'],
            ['target_respon_jam' => 721, 'target_selesai_jam' => 8761],
        ];

        foreach ($invalidPayloads as $payload) {
            $response = $this->actingAs($this->admin)
                ->from(route('sla.standar.index'))
                ->put(route('sla.standar.update'), [
                    'standar' => [
                        $this->kategoriJalan->id => $payload,
                    ],
                ]);

            $response->assertRedirect(route('sla.standar.index'));
            $response->assertSessionHasErrors();
        }
    }

    // =========================================================================
    // T-33.4 & T-33.5: PIMPINAN HANYA BACA (PUT 403), WARGA & PETUGAS 403
    // =========================================================================

    public function test_t33_4_pimpinan_dapat_melihat_tanpa_tombol_ubah_dan_put_ditolak_403(): void
    {
        $getResp = $this->actingAs($this->pimpinan)->get(route('sla.standar.index'));
        $getResp->assertOk();
        $getResp->assertSee('Jalan Raya / Trotoar');
        $getResp->assertSee('24 jam');
        $getResp->assertSee('168 jam');
        $getResp->assertDontSee('Simpan Standar Target');

        $putResp = $this->actingAs($this->pimpinan)->put(route('sla.standar.update'), [
            'standar' => [
                $this->kategoriJalan->id => [
                    'target_respon_jam' => 10,
                    'target_selesai_jam' => 40,
                ],
            ],
        ]);
        $putResp->assertForbidden();
    }

    public function test_t33_5_warga_petugas_dan_guest_ditolak_mengakses_standar_sla(): void
    {
        $this->get(route('sla.standar.index'))->assertRedirect(route('login'));

        foreach ([$this->warga, $this->petugas] as $user) {
            $this->actingAs($user)->get(route('sla.standar.index'))->assertForbidden();
            $this->actingAs($user)->put(route('sla.standar.update'), [
                'standar' => [
                    $this->kategoriJalan->id => [
                        'target_respon_jam' => 10,
                        'target_selesai_jam' => 40,
                    ],
                ],
            ])->assertForbidden();
        }
    }
}


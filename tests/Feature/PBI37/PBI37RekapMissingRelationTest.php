<?php

namespace Tests\Feature\PBI37;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PBI37RekapMissingRelationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_tc37_24_missing_region_and_category_references_remain_counted_and_show_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $kecamatan = Kecamatan::factory()->create(['nama_kecamatan' => 'Coblong']);
        $kelurahan = Kelurahan::factory()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_kelurahan' => 'Dago',
        ]);
        $kategori = KategoriInfrastruktur::factory()->create(['nama_kategori' => 'Jalan Rusak']);

        $ts = CarbonImmutable::create(2026, 10, 20, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));

        LaporanKerusakan::factory()->create([
            'nomor_tiket' => 'INFRA-UTUH-001',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'status' => 'selesai',
            'created_at' => $ts,
        ]);

        $orphan = LaporanKerusakan::factory()->create([
            'nomor_tiket' => 'INFRA-ORPHAN-002',
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'status' => 'diproses',
            'created_at' => $ts,
        ]);

        Schema::disableForeignKeyConstraints();
        DB::table('laporan_kerusakan')->where('id', $orphan->id)->update([
            'kelurahan_id' => 999999,
            'kategori_id' => 999999,
        ]);
        Schema::enableForeignKeyConstraints();

        // Integration check via service
        $data = app(RekapService::class)->getRekapData([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ], 1, 20);
        $this->assertSame(2, $data['stats']['total']);
        $this->assertCount(2, $data['laporanList']->items());

        // Feature check via HTTP endpoint
        $response = $this->actingAs($admin)->get(route('admin.rekap.index', [
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
        ]));

        $response->assertOk();
        $response->assertViewHas('stats', fn ($s) => $s['total'] === 2 && $s['diproses'] === 1 && $s['selesai'] === 1);
        $response->assertSee('INFRA-ORPHAN-002');
        $response->assertSee('Data wilayah tidak tersedia');
        $response->assertSee('Data kategori tidak tersedia');
    }
}

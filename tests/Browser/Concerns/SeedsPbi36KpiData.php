<?php

namespace Tests\Browser\Concerns;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

trait SeedsPbi36KpiData
{
    protected const KECAMATAN_BANDUNG_30 = [
        'Andir', 'Antapani', 'Arcamanik', 'Astana Anyar', 'Babakan Ciparay',
        'Bandung Kidul', 'Bandung Kulon', 'Bandung Wetan', 'Batununggal', 'Bojongloa Kaler',
        'Bojongloa Kidul', 'Buahbatu', 'Cibeunying Kaler', 'Cibeunying Kidul', 'Cibiru',
        'Cicendo', 'Cidadap', 'Cinambo', 'Coblong', 'Gedebage',
        'Kiaracondong', 'Lengkong', 'Mandalajati', 'Panyileukan', 'Rancasari',
        'Regol', 'Sukajadi', 'Sukasari', 'Sumur Bandung', 'Ujungberung',
    ];

    protected User $pim1;

    protected User $adm1;

    protected User $warga;

    /** @var array<string, Kelurahan> */
    protected array $kelurahanMap = [];

    /** @var array<string, KategoriInfrastruktur> */
    protected array $kategoriMap = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users') || ! Schema::hasTable('kecamatan') || ! Schema::hasTable('laporan_kerusakan')) {
            Artisan::call('migrate');
        }

        $this->seedPbi36KpiData();
    }

    protected function seedPbi36KpiData(): void
    {
        $this->pim1 = User::firstOrCreate(
            ['email' => 'pim1.pbi36@dsdabm.bandung.go.id'],
            [
                'name' => 'Pimpinan DSDABM PIM1',
                'password' => bcrypt('password'),
                'role' => 'pimpinan',
                'is_active' => true,
            ]
        );

        $this->adm1 = User::firstOrCreate(
            ['email' => 'adm1.pbi36@dsdabm.bandung.go.id'],
            [
                'name' => 'Admin DSDABM ADM1',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $this->warga = User::firstOrCreate(
            ['email' => 'warga.pbi36@bandung.go.id'],
            [
                'name' => 'Warga Pelapor PBI36',
                'password' => bcrypt('password'),
                'role' => 'warga',
                'is_active' => true,
            ]
        );

        $this->kategoriMap = [];
        foreach (['Jalan', 'Drainase', 'PJU', 'Jembatan'] as $idx => $katNama) {
            $this->kategoriMap[$katNama] = KategoriInfrastruktur::firstOrCreate(
                ['nama_kategori' => $katNama],
                [
                    'deskripsi' => "Kerusakan {$katNama}",
                    'bobot_prioritas' => ($idx % 3) + 1,
                ]
            );
        }

        Schema::disableForeignKeyConstraints();
        LaporanKerusakan::query()->delete();
        Kelurahan::query()->delete();
        Kecamatan::query()->delete();
        Schema::enableForeignKeyConstraints();

        $this->kelurahanMap = [];
        foreach (self::KECAMATAN_BANDUNG_30 as $idx => $nama) {
            $kode = sprintf('32.73.%02d', $idx + 1);
            $kec = Kecamatan::create([
                'kode_kecamatan' => $kode,
                'nama_kecamatan' => $nama,
            ]);

            $this->kelurahanMap[$nama] = Kelurahan::create([
                'kecamatan_id' => $kec->id,
                'kode_kelurahan' => sprintf('3273%02d1001', $idx + 1),
                'nama_kelurahan' => "Kelurahan {$nama}",
            ]);
        }

        // Fixtures PBI-36 (Bagian 6.5): LAP1..LAP4
        $this->insertFixtureLaporan('INFRA-001', 'Jalan', 'Coblong', 'menunggu_verifikasi', '2026-10-10 08:00:00');
        $this->insertFixtureLaporan('INFRA-002', 'Drainase', 'Gedebage', 'diproses', '2026-11-02 09:00:00');
        $this->insertFixtureLaporan('INFRA-003', 'PJU', 'Sukajadi', 'selesai', '2026-11-03 10:00:00');
        $this->insertFixtureLaporan('INFRA-004', 'Jembatan', 'Coblong', 'selesai', '2026-11-04 11:00:00');
    }

    protected function insertFixtureLaporan(
        string $tiket,
        string $kategori,
        string $kecamatan,
        string $status,
        string $createdAt
    ): LaporanKerusakan {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahanMap[$kecamatan]->id,
            'kategori_id' => $this->kategoriMap[$kategori]->id,
            'judul' => "Laporan {$tiket} {$kategori} {$kecamatan}",
            'deskripsi_kondisi' => 'Fixture PBI-36 Indikator KPI Dinas.',
            'latitude' => -6.8850000,
            'longitude' => 107.6150000,
            'foto_bukti_sebelum' => 'laporan/sebelum/test1.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
        ]);

        $lap->timestamps = false;
        $lap->created_at = Carbon::parse($createdAt, config('app.timezone'));
        $lap->save();

        return $lap->fresh();
    }
}

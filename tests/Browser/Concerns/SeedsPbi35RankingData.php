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

trait SeedsPbi35RankingData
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

    protected KategoriInfrastruktur $kategori;

    /** @var array<string, Kelurahan> */
    protected array $kelurahanMap = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users') || ! Schema::hasTable('kecamatan') || ! Schema::hasTable('laporan_kerusakan')) {
            Artisan::call('migrate');
        }

        $this->seedPbi35RankingData();
    }

    protected function seedPbi35RankingData(): void
    {
        $this->pim1 = User::firstOrCreate(
            ['email' => 'pim1.pbi35@dsdabm.bandung.go.id'],
            [
                'name' => 'Pimpinan DSDABM PIM1',
                'password' => bcrypt('password'),
                'role' => 'pimpinan',
                'is_active' => true,
            ]
        );

        $this->adm1 = User::firstOrCreate(
            ['email' => 'adm1.pbi35@dsdabm.bandung.go.id'],
            [
                'name' => 'Admin DSDABM ADM1',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $this->warga = User::firstOrCreate(
            ['email' => 'warga.pbi35@bandung.go.id'],
            [
                'name' => 'Warga Pelapor PBI35',
                'password' => bcrypt('password'),
                'role' => 'warga',
                'is_active' => true,
            ]
        );

        $this->kategori = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan'],
            [
                'deskripsi' => 'Kerusakan jalan',
                'bobot_prioritas' => 3,
            ]
        );

        // Bersihkan data uji pada database testing terisolasi agar tepat 30 kecamatan & 10 laporan fixture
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

        // KEC1: Coblong (5 laporan: 4 di Okt 2026, 1 di Nov 2026)
        $this->insertFixtureLaporan('INFRA-35-001', 'Coblong', '2026-10-05 08:00:00', 'menunggu_verifikasi');
        $this->insertFixtureLaporan('INFRA-35-002', 'Coblong', '2026-10-06 09:00:00', 'diproses');
        $this->insertFixtureLaporan('INFRA-35-003', 'Coblong', '2026-10-07 10:00:00', 'selesai');
        $this->insertFixtureLaporan('INFRA-35-004', 'Coblong', '2026-10-08 11:00:00', 'ditolak');
        $this->insertFixtureLaporan('INFRA-35-005', 'Coblong', '2026-11-02 09:30:00', 'menunggu_verifikasi');

        // KEC2: Gedebage (3 laporan di Nov 2026)
        $this->insertFixtureLaporan('INFRA-35-006', 'Gedebage', '2026-11-03 08:15:00', 'diproses');
        $this->insertFixtureLaporan('INFRA-35-007', 'Gedebage', '2026-11-05 13:00:00', 'selesai');
        $this->insertFixtureLaporan('INFRA-35-008', 'Gedebage', '2026-11-07 15:45:00', 'menunggu_verifikasi');

        // KEC3: Sukajadi (2 laporan di Nov 2026)
        $this->insertFixtureLaporan('INFRA-35-009', 'Sukajadi', '2026-11-04 10:00:00', 'selesai');
        $this->insertFixtureLaporan('INFRA-35-010', 'Sukajadi', '2026-11-06 14:20:00', 'diproses');

        // KEC4: Antapani (0 laporan) bersama 26 kecamatan lainnya
    }

    protected function insertFixtureLaporan(string $tiket, string $namaKecamatan, string $createdAt, string $status = 'menunggu_verifikasi'): LaporanKerusakan
    {
        $lap = LaporanKerusakan::create([
            'nomor_tiket' => $tiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kelurahanMap[$namaKecamatan]->id,
            'kategori_id' => $this->kategori->id,
            'judul' => "Laporan {$namaKecamatan} {$tiket}",
            'deskripsi_kondisi' => 'Fixture PBI-35 Tabel Ranking Kecamatan.',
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

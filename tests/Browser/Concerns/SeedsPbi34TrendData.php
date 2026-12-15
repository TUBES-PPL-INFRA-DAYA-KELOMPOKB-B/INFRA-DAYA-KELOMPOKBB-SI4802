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

trait SeedsPbi34TrendData
{
    protected User $pim1;

    protected User $adm1;

    protected User $warga;

    protected Kecamatan $kecamatan;

    protected Kelurahan $kelurahan;

    protected KategoriInfrastruktur $kategori;

    protected LaporanKerusakan $lap1;

    protected LaporanKerusakan $lap2;

    protected LaporanKerusakan $lap3;

    protected LaporanKerusakan $lap4;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users') || ! Schema::hasTable('laporan_kerusakan')) {
            Artisan::call('migrate');
        }

        $this->seedPbi34TrendData();
    }

    protected function seedPbi34TrendData(): void
    {
        $this->pim1 = User::firstOrCreate(
            ['email' => 'pim1.pbi34@dsdabm.bandung.go.id'],
            [
                'name' => 'Pimpinan DSDABM PIM1',
                'password' => bcrypt('password'),
                'role' => 'pimpinan',
                'is_active' => true,
            ]
        );

        $this->adm1 = User::firstOrCreate(
            ['email' => 'adm1.pbi34@dsdabm.bandung.go.id'],
            [
                'name' => 'Admin DSDABM ADM1',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $this->warga = User::firstOrCreate(
            ['email' => 'warga.pbi34@bandung.go.id'],
            [
                'name' => 'Warga Pelapor PBI34',
                'password' => bcrypt('password'),
                'role' => 'warga',
                'is_active' => true,
            ]
        );

        $this->kecamatan = Kecamatan::where('nama_kecamatan', 'Coblong')->first()
            ?? Kecamatan::firstOrCreate(
                ['kode_kecamatan' => 'BDG-P34'],
                ['nama_kecamatan' => 'Coblong']
            );

        $this->kelurahan = Kelurahan::where('kecamatan_id', $this->kecamatan->id)->first()
            ?? Kelurahan::firstOrCreate(
                ['kode_kelurahan' => 'BDG-P34-01'],
                [
                    'kecamatan_id' => $this->kecamatan->id,
                    'nama_kelurahan' => 'Dago',
                ]
            );

        $this->kategori = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan'],
            [
                'deskripsi' => 'Kerusakan jalan berlubang atau retak',
                'bobot_prioritas' => 3,
            ]
        );

        // Hapus laporan asing pada jendela pengujian 1-5 November 2026 agar fixture LAP1..LAP4 persis 4 data
        LaporanKerusakan::whereBetween('created_at', ['2026-11-01 00:00:00', '2026-11-05 23:59:59'])
            ->whereNotIn('nomor_tiket', ['INFRA-001', 'INFRA-002', 'INFRA-003', 'INFRA-004'])
            ->delete();

        $this->lap1 = $this->upsertFixtureLaporan('INFRA-001', 'Lubang Jalan Dago 1', '2026-11-01 08:30:00', 'menunggu_verifikasi');
        $this->lap2 = $this->upsertFixtureLaporan('INFRA-002', 'Lubang Jalan Dago 2', '2026-11-02 10:15:00', 'diproses');
        $this->lap3 = $this->upsertFixtureLaporan('INFRA-003', 'Drainase Tersumbat 3', '2026-11-03 14:45:00', 'selesai');
        $this->lap4 = $this->upsertFixtureLaporan('INFRA-004', 'Trotoar Rusak 4', '2026-11-05 16:00:00', 'selesai');
    }

    protected function upsertFixtureLaporan(string $tiket, string $judul, string $createdAt, string $status): LaporanKerusakan
    {
        $lap = LaporanKerusakan::updateOrCreate(
            ['nomor_tiket' => $tiket],
            [
                'warga_id' => $this->warga->id,
                'kelurahan_id' => $this->kelurahan->id,
                'kategori_id' => $this->kategori->id,
                'judul' => $judul,
                'deskripsi_kondisi' => 'Fixture PBI-34 Grafik Tren per Periode.',
                'latitude' => -6.8850000,
                'longitude' => 107.6150000,
                'foto_bukti_sebelum' => 'laporan/sebelum/test1.jpg',
                'status' => $status,
                'prioritas' => 'sedang',
            ]
        );

        $lap->timestamps = false;
        $lap->created_at = Carbon::parse($createdAt, config('app.timezone'));
        $lap->save();

        return $lap->fresh();
    }
}

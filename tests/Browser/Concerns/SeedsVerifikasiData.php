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

trait SeedsVerifikasiData
{
    protected User $admin;
    protected User $warga;
    protected Kecamatan $kecamatanCoblong;
    protected Kecamatan $kecamatanGedebage;
    protected KategoriInfrastruktur $kategoriJalan;
    protected KategoriInfrastruktur $kategoriDrainase;
    protected LaporanKerusakan $lap1;
    protected LaporanKerusakan $lap2;
    protected LaporanKerusakan $lap3;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users') || ! Schema::hasTable('laporan_kerusakan')) {
            Artisan::call('migrate');
        }

        $this->seedVerifikasiData();
    }

    protected function seedVerifikasiData(): void
    {
        LaporanKerusakan::whereNotIn('nomor_tiket', ['INFRA-001', 'INFRA-002', 'INFRA-003'])->delete();
        $this->admin = User::firstOrCreate(
            ['email' => 'admin.verifikasi@bandung.go.id'],
            [
                'name' => 'Admin DSDABM Testing',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        $this->warga = User::firstOrCreate(
            ['email' => 'warga.verifikasi@bandung.go.id'],
            [
                'name' => 'Warga Pelapor Testing',
                'password' => bcrypt('password'),
                'role' => 'warga',
            ]
        );

        $this->kecamatanCoblong = Kecamatan::where('nama_kecamatan', 'Coblong')->first()
            ?? Kecamatan::firstOrCreate(
                ['kode_kecamatan' => 'BDG-V01'],
                ['nama_kecamatan' => 'Coblong']
            );

        $this->kecamatanGedebage = Kecamatan::where('nama_kecamatan', 'Gedebage')->first()
            ?? Kecamatan::firstOrCreate(
                ['kode_kecamatan' => 'BDG-V02'],
                ['nama_kecamatan' => 'Gedebage']
            );

        $kelurahanCoblong = Kelurahan::where('kecamatan_id', $this->kecamatanCoblong->id)->first()
            ?? Kelurahan::firstOrCreate(
                ['kode_kelurahan' => 'BDG-V01-01'],
                [
                    'kecamatan_id' => $this->kecamatanCoblong->id,
                    'nama_kelurahan' => 'Dago',
                ]
            );

        $kelurahanGedebage = Kelurahan::where('kecamatan_id', $this->kecamatanGedebage->id)->first()
            ?? Kelurahan::firstOrCreate(
                ['kode_kelurahan' => 'BDG-V02-01'],
                [
                    'kecamatan_id' => $this->kecamatanGedebage->id,
                    'nama_kelurahan' => 'Cisaranten Kidul',
                ]
            );

        $this->kategoriJalan = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan'],
            [
                'deskripsi' => 'Kerusakan jalan berlubang atau retak',
                'bobot_prioritas' => 2,
            ]
        );

        $this->kategoriDrainase = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Drainase'],
            [
                'deskripsi' => 'Saluran drainase tersumbat atau meluap',
                'bobot_prioritas' => 1,
            ]
        );

        // Laporan 1: INFRA-001 (Jalan, Coblong, Menunggu Verifikasi, dibuat 2 hari lalu)
        $this->lap1 = LaporanKerusakan::updateOrCreate(
            ['nomor_tiket' => 'INFRA-001'],
            [
                'warga_id' => $this->warga->id,
                'kelurahan_id' => $kelurahanCoblong->id,
                'kategori_id' => $this->kategoriJalan->id,
                'judul' => 'Lubang Jalan Dago Atas',
                'deskripsi_kondisi' => 'Aspal berlubang cukup parah di depan minimarket.',
                'latitude' => -6.8850,
                'longitude' => 107.6150,
                'foto_bukti_sebelum' => 'laporan/sebelum/test1.jpg',
                'status' => 'menunggu_verifikasi',
                'prioritas' => 'sedang',
                'alasan_penolakan' => null,
            ]
        );
        $this->lap1->timestamps = false;
        $this->lap1->created_at = Carbon::now()->subDays(2);
        $this->lap1->save();

        // Laporan 2: INFRA-002 (Drainase, Gedebage, Diproses, dibuat 5 hari lalu)
        $this->lap2 = LaporanKerusakan::updateOrCreate(
            ['nomor_tiket' => 'INFRA-002'],
            [
                'warga_id' => $this->warga->id,
                'kelurahan_id' => $kelurahanGedebage->id,
                'kategori_id' => $this->kategoriDrainase->id,
                'judul' => 'Saluran Drainase Meluap',
                'deskripsi_kondisi' => 'Drainase tersumbat endapan lumpur.',
                'latitude' => -6.9500,
                'longitude' => 107.6800,
                'foto_bukti_sebelum' => 'laporan/sebelum/test2.jpg',
                'status' => 'diproses',
                'prioritas' => 'tinggi',
                'alasan_penolakan' => null,
            ]
        );
        $this->lap2->timestamps = false;
        $this->lap2->created_at = Carbon::now()->subDays(5);
        $this->lap2->save();

        // Laporan 3: INFRA-003 (Jalan, Coblong, Selesai, dibuat 7 hari lalu)
        $this->lap3 = LaporanKerusakan::updateOrCreate(
            ['nomor_tiket' => 'INFRA-003'],
            [
                'warga_id' => $this->warga->id,
                'kelurahan_id' => $kelurahanCoblong->id,
                'kategori_id' => $this->kategoriJalan->id,
                'judul' => 'Perbaikan Lubang Dago Telah Selesai',
                'deskripsi_kondisi' => 'Pekerjaan perbaikan jalan telah tuntas.',
                'latitude' => -6.8850,
                'longitude' => 107.6150,
                'foto_bukti_sebelum' => 'laporan/sebelum/test3.jpg',
                'status' => 'selesai',
                'prioritas' => 'sedang',
                'alasan_penolakan' => null,
            ]
        );
        $this->lap3->timestamps = false;
        $this->lap3->created_at = Carbon::now()->subDays(7);
        $this->lap3->save();
    }

    protected function createLaporanBaru(string $nomorTiket, string $judul, string $status = 'menunggu_verifikasi', ?string $alasanPenolakan = null): LaporanKerusakan
    {
        return LaporanKerusakan::create([
            'nomor_tiket' => $nomorTiket,
            'warga_id' => $this->warga->id,
            'kelurahan_id' => $this->kecamatanCoblong->kelurahan->first()->id,
            'kategori_id' => $this->kategoriJalan->id,
            'judul' => $judul,
            'deskripsi_kondisi' => "Deskripsi pengujian untuk laporan {$nomorTiket}.",
            'latitude' => -6.8850,
            'longitude' => 107.6150,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => $status,
            'prioritas' => 'sedang',
            'alasan_penolakan' => $alasanPenolakan,
        ]);
    }
}

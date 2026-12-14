<?php

namespace Database\Seeders;

use App\Models\KategoriInfrastruktur;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Database\Seeder;

class LaporanDummySeeder extends Seeder
{
    public function run(): void
    {
        $warga = User::where('role', 'warga')->first() ?? User::factory()->create([
            'email' => 'warga@bandung.go.id',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kelurahans = Kelurahan::all();
        $kategoris = KategoriInfrastruktur::all();

        if ($kategoris->isEmpty() || $kelurahans->isEmpty()) {
            return;
        }

        // Koordinat area Bandung
        $coords = [
            [-6.9147, 107.6098], // Alun-alun Bandung
            [-6.9025, 107.6186], // Gedung Sate
            [-6.8905, 107.6100], // Dago Cikapayang
            [-6.9215, 107.6070], // Asia Afrika
            [-6.9380, 107.6270], // Buah Batu
            [-6.9170, 107.6350], // Antapani
            [-6.9050, 107.5950], // Pasirkaliki
            [-6.8850, 107.5900], // Sukajadi
            [-6.9450, 107.5850], // Kopo
            [-6.9200, 107.6500], // Arcamanik
        ];

        $i = 0;
        foreach ($kategoris as $kategori) {
            $coord = $coords[$i % count($coords)];
            $kelurahan = $kelurahans->random();

            LaporanKerusakan::create([
                'nomor_tiket' => 'INFRA-'.date('Ymd').'-'.fake()->unique()->numerify('#####'),
                'warga_id' => $warga->id,
                'kelurahan_id' => $kelurahan->id,
                'kategori_id' => $kategori->id,
                'judul' => 'Kerusakan '.$kategori->nama_kategori.' di '.$kelurahan->nama_kelurahan,
                'deskripsi_kondisi' => 'Laporan titik kerusakan infrastruktur '.$kategori->nama_kategori.' membutuhkan penanganan segera.',
                'latitude' => $coord[0],
                'longitude' => $coord[1],
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $i % 3 === 0 ? 'selesai' : ($i % 2 === 0 ? 'diproses' : 'menunggu_verifikasi'),
                'prioritas' => $kategori->tingkat_keparahan_default ?? 'sedang',
            ]);
            $i++;
        }
    }
}

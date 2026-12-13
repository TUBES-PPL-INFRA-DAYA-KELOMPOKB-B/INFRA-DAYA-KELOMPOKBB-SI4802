<?php

namespace Database\Seeders;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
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

        $admin = User::where('role', 'admin')->first();
        $petugas = User::where('role', 'petugas')->first();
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

        // Variasi data realistis untuk Peta Publik (PBI-12) dan Grafik Capaian SLA (PBI-31)
        // [daysAgo, status, responHours, selesaiHours]
        $scenarios = [
            [2, 'selesai', 6, 36],      // Memenuhi respon & selesai (7 hari)
            [4, 'selesai', 18, 96],     // Memenuhi respon & selesai (7 hari)
            [5, 'selesai', 30, 190],    // Melewati respon & selesai (7 hari)
            [12, 'selesai', 12, 72],    // Memenuhi respon & selesai (30 hari)
            [18, 'diproses', 20, null], // Memenuhi respon, masih diproses (30 hari)
        ];

        $idx = 0;
        foreach ($kategoris as $katIdx => $kategori) {
            // 3 sampai 4 laporan per kategori agar grafik batang per kategori bervariasi & informatif
            $count = 3 + ($katIdx % 2);
            for ($j = 0; $j < $count; $j++) {
                $sc = $scenarios[($katIdx + $j) % count($scenarios)];
                [$daysAgo, $status, $responHours, $selesaiHours] = $sc;

                $createdAt = now()->subDays($daysAgo)->setTime(8 + ($j * 2), 0);
                $selesaiAt = $selesaiHours !== null ? (clone $createdAt)->addHours($selesaiHours) : null;
                $coord = $coords[$idx % count($coords)];
                $kelurahan = $kelurahans->random();

                $laporan = LaporanKerusakan::create([
                    'nomor_tiket' => 'INFRA-'.$createdAt->format('Ymd').'-'.fake()->unique()->numerify('#####'),
                    'warga_id' => $warga->id,
                    'kelurahan_id' => $kelurahan->id,
                    'kategori_id' => $kategori->id,
                    'judul' => 'Kerusakan '.$kategori->nama_kategori.' di '.$kelurahan->nama_kelurahan,
                    'deskripsi_kondisi' => 'Laporan titik kerusakan infrastruktur '.$kategori->nama_kategori.' membutuhkan penanganan.',
                    'latitude' => $coord[0],
                    'longitude' => $coord[1],
                    'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                    'status' => $status,
                    'prioritas' => $kategori->tingkat_keparahan_default ?? 'sedang',
                    'selesai_at' => $selesaiAt,
                ]);
                $laporan->timestamps = false;
                $laporan->created_at = $createdAt;
                $laporan->updated_at = $selesaiAt ?? $createdAt;
                $laporan->save();

                if ($admin && $petugas && $responHours !== null) {
                    $disposisi = DisposisiPenugasan::create([
                        'nomor_surat_tugas' => 'SPT-'.$createdAt->format('Ymd').'-'.fake()->unique()->numerify('#####'),
                        'laporan_id' => $laporan->id,
                        'admin_id' => $admin->id,
                        'petugas_id' => $petugas->id,
                        'tanggal_disposisi' => (clone $createdAt)->addHours($responHours),
                        'tenggat_waktu' => (clone $createdAt)->addDays(5)->toDateString(),
                        'catatan_instruksi' => 'Tindak lanjuti perbaikan sesuai standar SLA DSDABM.',
                        'status_penugasan' => $status === 'selesai' ? 'selesai' : 'sedang_dikerjakan',
                        'tanggal_selesai' => $selesaiAt?->toDateString(),
                    ]);

                    if ($status === 'selesai' && $selesaiAt !== null) {
                        HasilPerbaikan::create([
                            'disposisi_id' => $disposisi->id,
                            'petugas_id' => $petugas->id,
                            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
                            'catatan_perbaikan' => 'Perbaikan telah diselesaikan oleh regu lapangan.',
                            'tanggal_selesai' => $selesaiAt,
                        ]);
                    }
                }

                $idx++;
            }
        }
    }
}

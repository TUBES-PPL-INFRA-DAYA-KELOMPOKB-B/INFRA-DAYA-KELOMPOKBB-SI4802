<?php

namespace App\Services;

use App\Models\LaporanKerusakan;
use Carbon\CarbonInterface;

class TimelineService
{
    /**
     * Menyusun data linimasa (Timeline Stepper) secara kronologis dari tabel
     * laporan_kerusakan, disposisi_penugasan, serta data penyelesaian aktual.
     *
     * Penyesuaian skema aktual:
     * - Tabel hasil_perbaikan tidak berdiri sendiri; kolom selesai_at, catatan_perbaikan,
     *   dan foto_bukti_sesudah berada pada laporan_kerusakan serta disposisi_penugasan
     *   (tanggal_selesai, catatan_perbaikan, foto_bukti_sesudah).
     *
     * @return array{
     *     status: string,
     *     steps: array<int, array<string, mixed>>,
     *     proof: array<string, mixed>
     * }
     */
    public function buildTimeline(LaporanKerusakan $laporan): array
    {
        $laporan->loadMissing([
            'disposisi.petugas',
            'riwayatStatus',
        ]);

        $status = (string) $laporan->status;
        $disposisi = $laporan->disposisi;

        $submittedAt = $laporan->created_at;
        $disposisiAt = $disposisi?->tanggal_disposisi;
        $disposisiHasTime = $disposisiAt !== null && $disposisiAt->format('H:i:s') !== '00:00:00';

        // Jika kolom tanggal_disposisi di DB bertipe DATE (jam 00:00:00), gunakan created_at
        // dari record disposisi jika berada pada tanggal yang sama agar jam server tetap akurat,
        // atau tampilkan tanggal saja tanpa mengarang jam 00:00.
        if ($disposisiAt && ! $disposisiHasTime && $disposisi?->created_at && $disposisi->created_at->toDateString() === $disposisiAt->toDateString()) {
            $disposisiAt = $disposisi->created_at;
            $disposisiHasTime = true;
        }

        $riwayatDitolak = $laporan->riwayatStatus
            ->where('status', 'ditolak')
            ->sortByDesc('created_at')
            ->first();
        $rejectedAt = $riwayatDitolak?->created_at;

        $completedAt = $laporan->selesai_at ?? $disposisi?->tanggal_selesai;
        $hasCompletedTime = $laporan->selesai_at !== null;

        $catatanPerbaikan = $laporan->catatan_perbaikan ?: $disposisi?->catatan_perbaikan;
        $fotoPerbaikan = $laporan->foto_bukti_sesudah ?: $disposisi?->foto_bukti_sesudah;

        // Tahap 1: Laporan Diajukan / Menunggu Verifikasi
        $step1State = $status === 'menunggu_verifikasi' ? 'active' : 'completed';
        $step1 = [
            'number' => 1,
            'key' => 'submitted',
            'title' => 'Laporan Diajukan / Menunggu Verifikasi',
            'state' => $step1State,
            'timestamp' => $this->formatTimestamp($submittedAt, true),
            'raw_timestamp' => $submittedAt?->toIso8601String(),
            'description' => $status === 'menunggu_verifikasi'
                ? 'Laporan kerusakan telah diterima sistem dan sedang menunggu verifikasi Admin DSDABM.'
                : 'Laporan kerusakan telah diajukan oleh warga pelapor.',
            'meta' => [
                'nomor_tiket' => $laporan->nomor_tiket,
            ],
        ];

        // Tahap 2: Diverifikasi dan Diproses Petugas
        $step2State = match ($status) {
            'menunggu_verifikasi' => 'pending',
            'diproses' => 'active',
            'selesai' => 'completed',
            'ditolak' => 'skipped',
            default => 'pending',
        };

        $step2Description = match ($step2State) {
            'pending' => 'Menunggu verifikasi Admin DSDABM dan penugasan petugas lapangan.',
            'skipped' => 'Tahap ini tidak dilalui karena laporan ditolak pada proses verifikasi.',
            default => $disposisi
                ? 'Laporan telah diverifikasi dan didisposisikan kepada petugas lapangan.'
                : 'Laporan telah diverifikasi oleh Admin DSDABM dan sedang menunggu penerbitan disposisi petugas.',
        };

        $step2 = [
            'number' => 2,
            'key' => 'processed',
            'title' => 'Diverifikasi dan Diproses Petugas',
            'state' => $step2State,
            'timestamp' => in_array($step2State, ['active', 'completed'], true)
                ? $this->formatTimestamp($disposisiAt, $disposisiHasTime)
                : null,
            'raw_timestamp' => $disposisiAt?->toIso8601String(),
            'description' => $step2Description,
            'meta' => [
                'petugas_name' => $disposisi?->petugas?->name,
                'catatan_instruksi' => $disposisi?->catatan_instruksi,
                'nomor_surat_tugas' => $disposisi?->nomor_surat_tugas,
                'status_penugasan' => $disposisi?->status_penugasan,
            ],
        ];

        // Tahap 3: Selesai Diperbaiki atau Ditolak
        if ($status === 'ditolak') {
            $step3 = [
                'number' => 3,
                'key' => 'rejected',
                'title' => 'Ditolak',
                'state' => 'rejected',
                'timestamp' => $this->formatTimestamp($rejectedAt, true),
                'raw_timestamp' => $rejectedAt?->toIso8601String(),
                'description' => 'Laporan ditolak oleh Admin DSDABM pada tahap verifikasi.',
                'meta' => [
                    'alasan_penolakan' => $laporan->alasan_penolakan ?: 'Alasan penolakan tidak dicantumkan.',
                ],
            ];
        } elseif ($status === 'selesai') {
            $step3 = [
                'number' => 3,
                'key' => 'completed',
                'title' => 'Selesai Diperbaiki',
                'state' => 'completed',
                'timestamp' => $this->formatTimestamp($completedAt, $hasCompletedTime),
                'raw_timestamp' => $completedAt?->toIso8601String(),
                'description' => 'Perbaikan infrastruktur di lapangan telah selesai dilaksanakan.',
                'meta' => [
                    'catatan_perbaikan' => $catatanPerbaikan,
                    'foto_bukti_sesudah' => $fotoPerbaikan,
                    'has_proof' => (bool) ($fotoPerbaikan || $catatanPerbaikan),
                ],
            ];
        } else {
            $step3 = [
                'number' => 3,
                'key' => 'completed',
                'title' => 'Selesai Diperbaiki',
                'state' => 'pending',
                'timestamp' => null,
                'raw_timestamp' => null,
                'description' => 'Menunggu penyelesaian perbaikan fisik oleh petugas lapangan.',
                'meta' => [
                    'catatan_perbaikan' => null,
                    'foto_bukti_sesudah' => null,
                    'has_proof' => false,
                ],
            ];
        }

        return [
            'status' => $status,
            'steps' => [$step1, $step2, $step3],
            'proof' => [
                'available' => $status === 'selesai',
                'timestamp' => $status === 'selesai' ? $this->formatTimestamp($completedAt, $hasCompletedTime) : null,
                'catatan_perbaikan' => $catatanPerbaikan,
                'foto_bukti_sesudah' => $fotoPerbaikan,
                'petugas_name' => $disposisi?->petugas?->name,
            ],
        ];
    }

    protected function formatTimestamp(?CarbonInterface $date, bool $includeTime): ?string
    {
        if (! $date) {
            return null;
        }

        return $includeTime
            ? $date->translatedFormat('d M Y, H:i') . ' WIB'
            : $date->translatedFormat('d M Y');
    }
}

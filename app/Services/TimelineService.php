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

        [$disposisiAt, $disposisiHasTime] = $this->resolveDisposisiTimestamp($disposisi);
        $rejectedAt = $laporan->riwayatStatus
            ->where('status', 'ditolak')
            ->sortByDesc('created_at')
            ->first()
            ?->created_at;

        $completion = [
            'timestamp' => $laporan->selesai_at ?? $disposisi?->tanggal_selesai,
            'has_time' => $laporan->selesai_at !== null,
            'catatan' => $laporan->catatan_perbaikan ?: $disposisi?->catatan_perbaikan,
            'foto' => $laporan->foto_bukti_sesudah ?: $disposisi?->foto_bukti_sesudah,
        ];

        return [
            'status' => $status,
            'steps' => [
                $this->buildStep1($laporan, $status),
                $this->buildStep2($status, $disposisi, $disposisiAt, $disposisiHasTime),
                $this->buildStep3($laporan, $status, $rejectedAt, $completion),
            ],
            'proof' => $this->buildProofPayload($status, $completion, $disposisi),
        ];
    }

    /**
     * @return array{0: ?CarbonInterface, 1: bool}
     */
    protected function resolveDisposisiTimestamp(mixed $disposisi): array
    {
        $disposisiAt = $disposisi?->tanggal_disposisi;
        $hasTime = $disposisiAt !== null && $disposisiAt->format('H:i:s') !== '00:00:00';

        if ($disposisiAt && ! $hasTime && $disposisi?->created_at && $disposisi->created_at->toDateString() === $disposisiAt->toDateString()) {
            return [$disposisi->created_at, true];
        }

        return [$disposisiAt, $hasTime];
    }

    protected function buildStep1(LaporanKerusakan $laporan, string $status): array
    {
        return $this->makeStep(1, 'submitted', [
            'title' => 'Laporan Diajukan / Menunggu Verifikasi',
            'state' => $status === 'menunggu_verifikasi' ? 'active' : 'completed',
            'timestamp' => $laporan->created_at,
            'includeTime' => true,
            'description' => $status === 'menunggu_verifikasi'
                ? 'Laporan kerusakan telah diterima sistem dan sedang menunggu verifikasi Admin DSDABM.'
                : 'Laporan kerusakan telah diajukan oleh warga pelapor.',
            'meta' => ['nomor_tiket' => $laporan->nomor_tiket],
        ]);
    }

    protected function buildStep2(string $status, mixed $disposisi, ?CarbonInterface $disposisiAt, bool $hasTime): array
    {
        $state = match ($status) {
            'menunggu_verifikasi' => 'pending',
            'diproses' => 'active',
            'selesai' => 'completed',
            'ditolak' => 'skipped',
            default => 'pending',
        };

        $description = match ($state) {
            'pending' => 'Menunggu verifikasi Admin DSDABM dan penugasan petugas lapangan.',
            'skipped' => 'Tahap ini tidak dilalui karena laporan ditolak pada proses verifikasi.',
            default => $disposisi
                ? 'Laporan telah diverifikasi dan didisposisikan kepada petugas lapangan.'
                : 'Laporan telah diverifikasi oleh Admin DSDABM dan sedang menunggu penerbitan disposisi petugas.',
        };

        return $this->makeStep(2, 'processed', [
            'title' => 'Diverifikasi dan Diproses Petugas',
            'state' => $state,
            'timestamp' => in_array($state, ['active', 'completed'], true) ? $disposisiAt : null,
            'includeTime' => $hasTime,
            'description' => $description,
            'meta' => [
                'petugas_name' => $disposisi?->petugas?->name,
                'catatan_instruksi' => $disposisi?->catatan_instruksi,
                'nomor_surat_tugas' => $disposisi?->nomor_surat_tugas,
                'status_penugasan' => $disposisi?->status_penugasan,
            ],
        ]);
    }

    protected function buildStep3(LaporanKerusakan $laporan, string $status, ?CarbonInterface $rejectedAt, array $completion): array
    {
        if ($status === 'ditolak') {
            return $this->makeStep(3, 'rejected', [
                'title' => 'Ditolak',
                'state' => 'rejected',
                'timestamp' => $rejectedAt,
                'includeTime' => true,
                'description' => 'Laporan ditolak oleh Admin DSDABM pada tahap verifikasi.',
                'meta' => [
                    'alasan_penolakan' => $laporan->alasan_penolakan ?: 'Alasan penolakan tidak dicantumkan.',
                ],
            ]);
        }

        if ($status === 'selesai') {
            return $this->makeStep(3, 'completed', [
                'title' => 'Selesai Diperbaiki',
                'state' => 'completed',
                'timestamp' => $completion['timestamp'],
                'includeTime' => $completion['has_time'],
                'description' => 'Perbaikan infrastruktur di lapangan telah selesai dilaksanakan.',
                'meta' => [
                    'catatan_perbaikan' => $completion['catatan'],
                    'foto_bukti_sesudah' => $completion['foto'],
                    'has_proof' => (bool) ($completion['foto'] || $completion['catatan']),
                ],
            ]);
        }

        return $this->makeStep(3, 'completed', [
            'title' => 'Selesai Diperbaiki',
            'state' => 'pending',
            'timestamp' => null,
            'includeTime' => false,
            'description' => 'Menunggu penyelesaian perbaikan fisik oleh petugas lapangan.',
            'meta' => [
                'catatan_perbaikan' => null,
                'foto_bukti_sesudah' => null,
                'has_proof' => false,
            ],
        ]);
    }

    protected function buildProofPayload(string $status, array $completion, mixed $disposisi): array
    {
        $isCompleted = $status === 'selesai';

        return [
            'available' => $isCompleted,
            'timestamp' => $isCompleted ? $this->formatTimestamp($completion['timestamp'], $completion['has_time']) : null,
            'catatan_perbaikan' => $completion['catatan'],
            'foto_bukti_sesudah' => $completion['foto'],
            'petugas_name' => $disposisi?->petugas?->name,
        ];
    }

    protected function makeStep(int $number, string $key, array $details): array
    {
        $timestamp = $details['timestamp'] ?? null;

        return [
            'number' => $number,
            'key' => $key,
            'title' => $details['title'],
            'state' => $details['state'],
            'timestamp' => $this->formatTimestamp($timestamp, (bool) ($details['includeTime'] ?? false)),
            'raw_timestamp' => $timestamp?->toIso8601String(),
            'description' => $details['description'],
            'meta' => $details['meta'],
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

<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\LaporanKerusakan;
use Carbon\CarbonInterface;

class TimelineService
{
    /**
     * Menyusun data linimasa (Timeline Stepper) secara kronologis dari tabel
     * laporan_kerusakan, disposisi_penugasan, serta data penyelesaian aktual.
     *
     * @return array{
     *     status: string,
     *     steps: array<int, array<string, mixed>>,
     *     proof: array<string, mixed>
     * }
     */
    public function buildTimeline(LaporanKerusakan $laporan): array
    {
        $laporan->loadMissing(['disposisi.petugas', 'riwayatStatus']);

        $status = (string) $laporan->status;
        $disposisi = $laporan->disposisi;
        $completion = $laporan->completionDetails();

        return [
            'status' => $status,
            'steps' => [
                $this->buildSubmittedStep($laporan, $status),
                $this->buildProcessedStep($disposisi, $status),
                $this->buildFinalStep($laporan, $status, $completion),
            ],
            'proof' => $this->buildProofPayload($status, $completion, $disposisi),
        ];
    }

    protected function buildSubmittedStep(LaporanKerusakan $laporan, string $status): array
    {
        $isPending = $status === 'menunggu_verifikasi';

        return $this->makeStep(
            number: 1,
            key: 'submitted',
            title: 'Laporan Diajukan / Menunggu Verifikasi',
            state: $isPending ? 'active' : 'completed',
            timestamp: $laporan->created_at,
            includeTime: true,
            description: $isPending
                ? 'Laporan kerusakan telah diterima sistem dan sedang menunggu verifikasi Admin DSDABM.'
                : 'Laporan kerusakan telah diajukan oleh warga pelapor.',
            meta: ['nomor_tiket' => $laporan->nomor_tiket],
        );
    }

    protected function buildProcessedStep(?DisposisiPenugasan $disposisi, string $status): array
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

        $timeInfo = ($disposisi && in_array($state, ['active', 'completed'], true))
            ? $disposisi->effectiveDisposisiTimestamp()
            : ['timestamp' => null, 'has_time' => false];

        return $this->makeStep(
            number: 2,
            key: 'processed',
            title: 'Diverifikasi dan Diproses Petugas',
            state: $state,
            timestamp: $timeInfo['timestamp'],
            includeTime: $timeInfo['has_time'],
            description: $description,
            meta: $disposisi?->timelineMeta() ?? [
                'petugas_name' => null,
                'catatan_instruksi' => null,
                'nomor_surat_tugas' => null,
                'status_penugasan' => null,
            ],
        );
    }

    protected function buildFinalStep(LaporanKerusakan $laporan, string $status, array $completion): array
    {
        if ($status === 'ditolak') {
            return $this->makeStep(
                number: 3,
                key: 'rejected',
                title: 'Ditolak',
                state: 'rejected',
                timestamp: $laporan->latestRejectionAt(),
                includeTime: true,
                description: 'Laporan ditolak oleh Admin DSDABM pada tahap verifikasi.',
                meta: ['alasan_penolakan' => $laporan->alasan_penolakan ?: 'Alasan penolakan tidak dicantumkan.'],
            );
        }

        if ($status === 'selesai') {
            return $this->makeStep(
                number: 3,
                key: 'completed',
                title: 'Selesai Diperbaiki',
                state: 'completed',
                timestamp: $completion['timestamp'],
                includeTime: $completion['has_time'],
                description: 'Perbaikan infrastruktur di lapangan telah selesai dilaksanakan.',
                meta: [
                    'catatan_perbaikan' => $completion['catatan'],
                    'foto_bukti_sesudah' => $completion['foto'],
                    'has_proof' => (bool) ($completion['foto'] || $completion['catatan']),
                ],
            );
        }

        return $this->makeStep(
            number: 3,
            key: 'completed',
            title: 'Selesai Diperbaiki',
            state: 'pending',
            timestamp: null,
            includeTime: false,
            description: 'Menunggu penyelesaian perbaikan fisik oleh petugas lapangan.',
            meta: [
                'catatan_perbaikan' => null,
                'foto_bukti_sesudah' => null,
                'has_proof' => false,
            ],
        );
    }

    protected function buildProofPayload(string $status, array $completion, ?DisposisiPenugasan $disposisi): array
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

    protected function makeStep(
        int $number,
        string $key,
        string $title,
        string $state,
        ?CarbonInterface $timestamp,
        bool $includeTime,
        string $description,
        array $meta
    ): array {
        return [
            'number' => $number,
            'key' => $key,
            'title' => $title,
            'state' => $state,
            'timestamp' => $this->formatTimestamp($timestamp, $includeTime),
            'raw_timestamp' => $timestamp?->toIso8601String(),
            'description' => $description,
            'meta' => $meta,
        ];
    }

    protected function formatTimestamp(?CarbonInterface $date, bool $includeTime): ?string
    {
        if (! $date) {
            return null;
        }

        return $includeTime
            ? $date->translatedFormat('d M Y, H:i').' WIB'
            : $date->translatedFormat('d M Y');
    }
}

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
    /**
     * [PBI-25] Menyusun data linimasa 3 tahap (Diajukan -> Diproses -> Hasil Akhir) beserta bukti perbaikan.
     */
    public function buildTimeline(LaporanKerusakan $laporan): array
    {
        // Muat relasi yang belum ter-load untuk mencegah N+1 query saat render linimasa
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

        return $this->makeStep(1, 'submitted', [
            'title' => 'Laporan Diajukan / Menunggu Verifikasi',
            'state' => $isPending ? 'active' : 'completed',
            'timestamp' => $laporan->created_at,
            'includeTime' => true,
            'description' => $isPending
                ? 'Laporan kerusakan telah diterima sistem dan sedang menunggu verifikasi Admin DSDABM.'
                : 'Laporan kerusakan telah diajukan oleh warga pelapor.',
            'meta' => ['nomor_tiket' => $laporan->nomor_tiket],
        ]);
    }

    protected function buildProcessedStep(?DisposisiPenugasan $disposisi, string $status): array
    {
        $state = $this->resolveProcessedState($status);
        $timeInfo = ($disposisi && in_array($state, ['active', 'completed'], true))
            ? $disposisi->effectiveDisposisiTimestamp()
            : ['timestamp' => null, 'has_time' => false];

        return $this->makeStep(2, 'processed', [
            'title' => 'Diverifikasi dan Diproses Petugas',
            'state' => $state,
            'timestamp' => $timeInfo['timestamp'],
            'includeTime' => $timeInfo['has_time'],
            'description' => $this->resolveProcessedDescription($state, $disposisi !== null),
            'meta' => $disposisi?->timelineMeta() ?? [
                'petugas_name' => null,
                'catatan_instruksi' => null,
                'nomor_surat_tugas' => null,
                'status_penugasan' => null,
            ],
        ]);
    }

    /**
     * [PBI-25] Memetakan status laporan ke state tahap ke-2 (pending/active/completed/skipped).
     */
    protected function resolveProcessedState(string $status): string
    {
        return match ($status) {
            'menunggu_verifikasi' => 'pending',
            'diproses' => 'active',
            'selesai' => 'completed',
            'ditolak' => 'skipped',
            default => 'pending',
        };
    }

    protected function resolveProcessedDescription(string $state, bool $hasDisposisi): string
    {
        return match ($state) {
            'pending' => 'Menunggu verifikasi Admin DSDABM dan penugasan petugas lapangan.',
            'skipped' => 'Tahap ini tidak dilalui karena laporan ditolak pada proses verifikasi.',
            default => $hasDisposisi
                ? 'Laporan telah diverifikasi dan didisposisikan kepada petugas lapangan.'
                : 'Laporan telah diverifikasi oleh Admin DSDABM dan sedang menunggu penerbitan disposisi petugas.',
        };
    }

    protected function buildFinalStep(LaporanKerusakan $laporan, string $status, array $completion): array
    {
        return match ($status) {
            'ditolak' => $this->buildRejectedStep($laporan),
            'selesai' => $this->buildCompletedStep($completion),
            default => $this->buildPendingCompletionStep(),
        };
    }

    protected function buildRejectedStep(LaporanKerusakan $laporan): array
    {
        return $this->makeStep(3, 'rejected', [
            'title' => 'Ditolak',
            'state' => 'rejected',
            'timestamp' => $this->latestRejectionAt($laporan),
            'includeTime' => true,
            'description' => 'Laporan ditolak oleh Admin DSDABM pada tahap verifikasi.',
            'meta' => ['alasan_penolakan' => $laporan->alasan_penolakan ?: 'Alasan penolakan tidak dicantumkan.'],
        ]);
    }

    protected function latestRejectionAt(LaporanKerusakan $laporan): ?CarbonInterface
    {
        $riwayat = $laporan->riwayatStatus
            ->where('status', 'ditolak')
            ->sortByDesc('created_at')
            ->first();

        return $riwayat?->created_at;
    }

    protected function buildCompletedStep(array $completion): array
    {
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

    protected function buildPendingCompletionStep(): array
    {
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
            ? $date->translatedFormat('d M Y, H:i').' WIB'
            : $date->translatedFormat('d M Y');
    }
}

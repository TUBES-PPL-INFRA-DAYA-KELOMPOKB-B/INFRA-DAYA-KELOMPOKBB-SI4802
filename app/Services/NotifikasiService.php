<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotifikasiService
{
    
    public function getNotificationsForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Notifikasi::with('laporan')
            ->forUser($userId)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

   
    public function getUnreadCount(int $userId): int
    {
        return Notifikasi::forUser($userId)->unread()->count();
    }

    
    public function createForLaporan(
        LaporanKerusakan $laporan,
        string $judul,
        string $pesan,
        ?string $statusLaporan = null
    ): Notifikasi {
        return Notifikasi::create([
            'user_id' => $laporan->warga_id,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => $judul,
            'pesan' => $pesan,
            'status_laporan' => $statusLaporan ?? $laporan->status,
            'read_at' => null,
        ]);
    }

    
    public function notifyStatusChanged(LaporanKerusakan $laporan, string $newStatus): ?Notifikasi
    {
        if (! $laporan->warga_id) {
            return null;
        }

        $payload = $this->buildStatusPayload($laporan, $newStatus);
        if ($payload === null) {
            return null;
        }

        return $this->createForRecipient((int) $laporan->warga_id, $laporan, $payload);
    }

    
    public function notifyDisposisiCreated(DisposisiPenugasan $disposisi): ?Notifikasi
    {
        $laporan = $disposisi->laporan ?? LaporanKerusakan::find($disposisi->laporan_id);
        if (! $laporan) {
            return null;
        }

        $wargaNotif = null;
        if ($laporan->warga_id) {
            $wargaNotif = $this->createForRecipient((int) $laporan->warga_id, $laporan, [
                'judul' => 'Disposisi diterbitkan',
                'pesan' => "Disposisi penugasan ke petugas lapangan telah diterbitkan untuk laporan dengan kode tiket {$laporan->nomor_tiket}.",
                'status_laporan' => 'disposisi',
            ]);
        }

        // TC28-01: Notifikasi tugas baru untuk Petugas Lapangan yang ditugaskan
        if ($disposisi->petugas_id) {
            $this->createForRecipient((int) $disposisi->petugas_id, $laporan, [
                'judul' => 'Penugasan lapangan baru',
                'pesan' => "Anda ditugaskan menangani laporan kerusakan dengan kode tiket {$laporan->nomor_tiket}.",
                'status_laporan' => 'ditugaskan',
            ]);
        }

        return $wargaNotif;
    }

    /**
     * @param  array{judul: string, pesan: string, status_laporan: string}  $payload
     */
    // Simpan 1 baris notifikasi ke database (read_at = null)
    private function createForRecipient(int $userId, LaporanKerusakan $laporan, array $payload): Notifikasi
    {
        return Notifikasi::create([
            'user_id' => $userId,
            'laporan_id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => $payload['judul'],
            'pesan' => $payload['pesan'],
            'status_laporan' => $payload['status_laporan'],
            'read_at' => null,
        ]);
    }

    /**
     * @return array{judul: string, pesan: string, status_laporan: string}|null
     */
    // Mapping judul & pesan otomatis sesuai status baru laporan
    private function buildStatusPayload(LaporanKerusakan $laporan, string $newStatus): ?array
    {
        $tiket = $laporan->nomor_tiket;

        return match ($newStatus) {
            'diproses' => [
                'judul' => 'Laporan diverifikasi',
                'pesan' => "Laporan Anda dengan kode tiket {$tiket} telah diverifikasi oleh Admin DSDABM dan sedang diproses untuk tindak lanjut.",
                'status_laporan' => 'diproses',
            ],
            'ditolak' => [
                'judul' => 'Laporan ditolak',
                'pesan' => "Laporan Anda dengan kode tiket {$tiket} ditolak oleh verifikator."
                    . ($laporan->alasan_penolakan ? " Alasan: {$laporan->alasan_penolakan}" : ''),
                'status_laporan' => 'ditolak',
            ],
            'selesai' => [
                'judul' => 'Perbaikan selesai',
                'pesan' => "Perbaikan untuk laporan dengan kode tiket {$tiket} telah selesai dikerjakan oleh petugas lapangan.",
                'status_laporan' => 'selesai',
            ],
            'dibatalkan' => [
                'judul' => 'Laporan dibatalkan',
                'pesan' => "Laporan Anda dengan kode tiket {$tiket} telah dibatalkan.",
                'status_laporan' => 'dibatalkan',
            ],
            default => null,
        };
    }

    
    public function notifyDisposisiStatusChanged(DisposisiPenugasan $disposisi, string $newStatusPenugasan): ?Notifikasi
    {
        $laporan = $disposisi->laporan ?? LaporanKerusakan::find($disposisi->laporan_id);
        if (! $laporan || ! $laporan->warga_id) {
            return null;
        }

        return match ($newStatusPenugasan) {
            'diterima' => $this->createForLaporan(
                $laporan,
                'Penugasan diterima petugas',
                "Petugas lapangan telah menerima penugasan untuk laporan dengan kode tiket {$laporan->nomor_tiket}.",
                'diterima'
            ),
            'sedang_dikerjakan', 'dalam_pengerjaan' => $this->createForLaporan(
                $laporan,
                'Perbaikan dimulai',
                "Petugas lapangan telah memulai pengerjaan perbaikan di lokasi untuk laporan dengan kode tiket {$laporan->nomor_tiket}.",
                'sedang_dikerjakan'
            ),
            default => null,
        };
    }

    
    public function markAsRead(Notifikasi $notifikasi): bool
    {
        return $notifikasi->markAsRead();
    }

    
    public function markAllAsRead(int $userId): int
    {
        return Notifikasi::forUser($userId)
            ->unread()
            ->update(['read_at' => now()]);
    }
}


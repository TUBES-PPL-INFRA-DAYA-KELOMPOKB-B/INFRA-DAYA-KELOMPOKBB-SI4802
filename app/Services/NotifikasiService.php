<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotifikasiService
{
    /**
     * Mengambil daftar notifikasi milik pengguna secara kronologis (terbaru di atas).
     */
    public function getNotificationsForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Notifikasi::with('laporan')
            ->forUser($userId)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menghitung jumlah notifikasi yang belum dibaca oleh pengguna.
     */
    public function getUnreadCount(int $userId): int
    {
        return Notifikasi::forUser($userId)->unread()->count();
    }

    /**
     * Membuat record notifikasi baru untuk pemilik laporan.
     */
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

    /**
     * Pemicu notifikasi saat status laporan_kerusakan berubah.
     */
    public function notifyStatusChanged(LaporanKerusakan $laporan, string $newStatus): ?Notifikasi
    {
        if (! $laporan->warga_id) {
            return null;
        }

        $tiket = $laporan->nomor_tiket;

        return match ($newStatus) {
            'diproses' => $this->createForLaporan(
                $laporan,
                'Laporan diverifikasi',
                "Laporan Anda dengan kode tiket {$tiket} telah diverifikasi oleh Admin DSDABM dan sedang diproses untuk tindak lanjut.",
                'diproses'
            ),
            'ditolak' => $this->createForLaporan(
                $laporan,
                'Laporan ditolak',
                "Laporan Anda dengan kode tiket {$tiket} ditolak oleh verifikator."
                    . ($laporan->alasan_penolakan ? " Alasan: {$laporan->alasan_penolakan}" : ''),
                'ditolak'
            ),
            'selesai' => $this->createForLaporan(
                $laporan,
                'Perbaikan selesai',
                "Perbaikan untuk laporan dengan kode tiket {$tiket} telah selesai dikerjakan oleh petugas lapangan.",
                'selesai'
            ),
            'dibatalkan' => $this->createForLaporan(
                $laporan,
                'Laporan dibatalkan',
                "Laporan Anda dengan kode tiket {$tiket} telah dibatalkan.",
                'dibatalkan'
            ),
            default => null,
        };
    }

    /**
     * Pemicu notifikasi saat disposisi diterbitkan ke petugas lapangan (untuk Warga & Petugas).
     */
    public function notifyDisposisiCreated(DisposisiPenugasan $disposisi): ?Notifikasi
    {
        $laporan = $disposisi->laporan ?? LaporanKerusakan::find($disposisi->laporan_id);
        if (! $laporan) {
            return null;
        }

        $wargaNotif = null;
        if ($laporan->warga_id) {
            $wargaNotif = $this->createForLaporan(
                $laporan,
                'Disposisi diterbitkan',
                "Disposisi penugasan ke petugas lapangan telah diterbitkan untuk laporan dengan kode tiket {$laporan->nomor_tiket}.",
                'disposisi'
            );
        }

        // TC28-01: Notifikasi tugas baru untuk Petugas Lapangan yang ditugaskan
        if ($disposisi->petugas_id) {
            Notifikasi::create([
                'user_id' => $disposisi->petugas_id,
                'laporan_id' => $laporan->id,
                'nomor_tiket' => $laporan->nomor_tiket,
                'judul' => 'Penugasan lapangan baru',
                'pesan' => "Anda ditugaskan menangani laporan kerusakan dengan kode tiket {$laporan->nomor_tiket}.",
                'status_laporan' => 'ditugaskan',
                'read_at' => null,
            ]);
        }

        return $wargaNotif;
    }

    /**
     * Pemicu notifikasi saat status penugasan petugas berubah (misal: perbaikan dimulai).
     */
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

    /**
     * Menandai satu notifikasi sebagai telah dibaca.
     */
    public function markAsRead(Notifikasi $notifikasi): bool
    {
        return $notifikasi->markAsRead();
    }

    /**
     * Menandai seluruh notifikasi belum dibaca milik pengguna sebagai telah dibaca.
     */
    public function markAllAsRead(int $userId): int
    {
        return Notifikasi::forUser($userId)
            ->unread()
            ->update(['read_at' => now()]);
    }
}


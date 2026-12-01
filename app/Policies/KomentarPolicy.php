<?php

namespace App\Policies;

use App\Models\LaporanKerusakan;
use App\Models\User;

class KomentarPolicy
{
    /**
     * Hanya Warga pelapor, Admin DSDABM, atau Petugas Lapangan yang memiliki disposisi aktif
     * pada laporan tersebut yang boleh melihat riwayat komentar. Pimpinan ditolak secara default.
     */
    public function viewAnyForLaporan(User $user, LaporanKerusakan $laporan): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $laporan->warga_id === (int) $user->id) {
            return true;
        }

        if ($user->isPetugas()) {
            return $laporan->disposisi()
                ->where('petugas_id', $user->id)
                ->exists();
        }

        return false;
    }

    /**
     * Hak kirim komentar mengikuti aturan otorisasi yang sama.
     */
    public function createForLaporan(User $user, LaporanKerusakan $laporan): bool
    {
        return $this->viewAnyForLaporan($user, $laporan);
    }
}

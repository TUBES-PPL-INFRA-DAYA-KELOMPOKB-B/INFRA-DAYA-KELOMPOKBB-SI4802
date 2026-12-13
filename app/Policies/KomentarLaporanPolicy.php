<?php

namespace App\Policies;

use App\Models\LaporanKerusakan;
use App\Models\User;

class KomentarLaporanPolicy
{
    /**
     * Hanya Warga pemilik tiket, Admin DSDABM, dan Petugas Lapangan yang ditugaskan
     * yang dapat melihat atau mengakses diskusi pada tiket laporan terkait (NFR-02).
     */
    public function viewKomentar(User $user, LaporanKerusakan $laporan): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isWarga()) {
            return (int) $laporan->warga_id === (int) $user->id;
        }

        if ($user->isPetugas()) {
            $disposisi = $laporan->disposisi;

            return $disposisi !== null && (int) $disposisi->petugas_id === (int) $user->id;
        }

        return false;
    }

    /**
     * Hanya pihak berwenang (Warga pemilik, Admin DSDABM, Petugas ditugaskan)
     * yang dapat mengirim komentar, dan hanya jika status laporan BUKAN 'dibatalkan'.
     */
    public function createKomentar(User $user, LaporanKerusakan $laporan): bool
    {
        if ($laporan->status === 'dibatalkan') {
            return false;
        }

        return $this->viewKomentar($user, $laporan);
    }
}


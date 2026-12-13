<?php

namespace App\Policies;

use App\Models\LaporanKerusakan;
use App\Models\User;

class UmpanBalikPolicy
{
    /**
     * Hanya Warga pemilik tiket berstatus 'selesai' yang boleh mengakses halaman penilaian (NFR-02).
     */
    public function viewPenilaian(User $user, LaporanKerusakan $laporan): bool
    {
        if (! $user->isWarga()) {
            return false;
        }

        if ((int) $laporan->warga_id !== (int) $user->id) {
            return false;
        }

        return $laporan->status === 'selesai';
    }

    /**
     * Hanya Warga pemilik tiket berstatus 'selesai' yang BELUM pernah dinilai
     * yang boleh mengirimkan penilaian baru (aturan one-time submission 1:1).
     */
    public function createPenilaian(User $user, LaporanKerusakan $laporan): bool
    {
        if (! $this->viewPenilaian($user, $laporan)) {
            return false;
        }

        return ! $laporan->umpanBalik()->exists();
    }
}


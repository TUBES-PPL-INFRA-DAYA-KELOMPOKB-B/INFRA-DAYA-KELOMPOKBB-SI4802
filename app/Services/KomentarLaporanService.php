<?php

namespace App\Services;

use App\Models\KomentarLaporan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

class KomentarLaporanService
{
    /**
     * Mengambil daftar komentar laporan secara kronologis (terlama ke terbaru).
     *
     * @return Collection<int, KomentarLaporan>
     */
    public function getKomentarKronologis(LaporanKerusakan $laporan): Collection
    {
        return KomentarLaporan::with('user')
            ->where('laporan_id', $laporan->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Menyimpan komentar baru pada tiket laporan yang aktif (bukan 'dibatalkan').
     *
     * @throws AuthorizationException
     */
    public function storeKomentar(LaporanKerusakan $laporan, User $user, string $isiKomentar): KomentarLaporan
    {
        if ($laporan->status === 'dibatalkan') {
            throw new AuthorizationException('Kolom komentar telah ditutup karena laporan dibatalkan.');
        }

        return KomentarLaporan::create([
            'laporan_id' => $laporan->id,
            'user_id' => $user->id,
            'isi_komentar' => $isiKomentar,
        ]);
    }
}


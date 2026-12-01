<?php

namespace App\Services;

use App\Models\LaporanKerusakan;
use App\Models\Upvote;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpvoteService
{
    /**
     * Memberikan upvote pada laporan kerusakan oleh warga yang login (PBI-40 / FR-40-02, FR-40-03, FR-40-05, FR-40-06).
     *
     * @return array{upvotes_count: int, upvoted: bool, can_cancel: bool, already_upvoted?: bool}
     */
    public function upvote(int $laporanId, User $user): array
    {
        if (config('infradaya.upvote.require_warga_role', true) && ! $user->isWarga()) {
            throw new HttpException(403, 'Hanya akun dengan peran Warga yang dapat memberikan upvote.');
        }

        try {
            return DB::transaction(function () use ($laporanId, $user) {
                $laporan = LaporanKerusakan::lockForUpdate()->findOrFail($laporanId);

                if (! $laporan->canReceiveUpvote()) {
                    throw new HttpException(422, 'Upvote hanya tersedia untuk laporan dengan status Menunggu Verifikasi atau Diproses.');
                }

                if (! config('infradaya.upvote.allow_self_upvote', false) && (int) $laporan->warga_id === (int) $user->id) {
                    throw new HttpException(422, 'Anda tidak dapat memberikan upvote pada laporan yang Anda buat sendiri.');
                }

                $alreadyUpvoted = Upvote::where('laporan_id', $laporan->id)
                    ->where('warga_id', $user->id)
                    ->exists();

                if ($alreadyUpvoted) {
                    throw new HttpException(409, 'Anda sudah memberikan upvote pada laporan ini.');
                }

                Upvote::create([
                    'laporan_id' => $laporan->id,
                    'warga_id' => $user->id,
                ]);

                return [
                    'upvotes_count' => $laporan->upvotes()->count(),
                    'upvoted' => true,
                    'can_cancel' => (bool) config('infradaya.upvote.allow_cancel', true),
                ];
            });
        } catch (QueryException $e) {
            // Tangani race condition unique constraint (upvotes_laporan_warga_unique)
            if ((string) $e->getCode() === '23000') {
                throw new HttpException(409, 'Anda sudah memberikan upvote pada laporan ini.');
            }

            throw $e;
        }
    }

    /**
     * Membatalkan upvote yang sebelumnya diberikan oleh warga (PBI-40 / FR-40-04, FR-40-05, AC-40-05).
     *
     * @return array{upvotes_count: int, upvoted: bool}
     */
    public function cancelUpvote(int $laporanId, User $user): array
    {
        if (! config('infradaya.upvote.allow_cancel', true)) {
            throw new HttpException(403, 'Pembatalan upvote tidak diaktifkan.');
        }

        if (config('infradaya.upvote.require_warga_role', true) && ! $user->isWarga()) {
            throw new HttpException(403, 'Hanya akun dengan peran Warga yang dapat membatalkan upvote.');
        }

        return DB::transaction(function () use ($laporanId, $user) {
            $laporan = LaporanKerusakan::lockForUpdate()->findOrFail($laporanId);

            if (! $laporan->canReceiveUpvote()) {
                throw new HttpException(422, 'Upvote pada laporan yang sudah selesai atau ditolak tidak dapat diubah.');
            }

            $upvote = Upvote::where('laporan_id', $laporan->id)
                ->where('warga_id', $user->id)
                ->first();

            if (! $upvote) {
                throw new HttpException(422, 'Anda belum memberikan upvote pada laporan ini.');
            }

            $upvote->delete();

            return [
                'upvotes_count' => $laporan->upvotes()->count(),
                'upvoted' => false,
            ];
        });
    }
}

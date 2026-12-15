<?php

namespace App\Support;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

final class TransaksiPenugasan
{
    public static function jalankan(Closure $operasi): mixed
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || $db->transactionLevel() > 0) {
            return $db->transaction($operasi);
        }

        // Baca ulang status laporan dan petugas setelah transaksi gagal dibatalkan.
        return retry(
            [30, 60, 120, 240, 480],
            fn () => $db->transaction($operasi),
            when: static fn (Throwable $error): bool =>
                $error instanceof QueryException
                && ((int) ($error->errorInfo[1] ?? 0) & 0xff) === 5
                && $db->transactionLevel() === 0
                && !$db->getPdo()->inTransaction()
        );
    }
}

<?php

namespace App\Observers;

use App\Models\LaporanKerusakan;
use App\Services\NotifikasiService;

class LaporanKerusakanObserver
{
    public function __construct(
        protected NotifikasiService $notifikasiService,
    ) {}

    /**
     * Tangani event pembaruan LaporanKerusakan untuk memicu notifikasi perubahan status.
     */
    public function updated(LaporanKerusakan $laporan): void
    {
        if ($laporan->wasChanged('status')) {
            $this->notifikasiService->notifyStatusChanged($laporan, (string) $laporan->status);
        }
    }
}


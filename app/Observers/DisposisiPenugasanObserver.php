<?php

namespace App\Observers;

use App\Models\DisposisiPenugasan;
use App\Services\NotifikasiService;

class DisposisiPenugasanObserver
{
    public function __construct(
        protected NotifikasiService $notifikasiService,
    ) {}

    /**
     * Tangani event pembuatan disposisi penugasan petugas lapangan.
     */
    public function created(DisposisiPenugasan $disposisi): void
    {
        $this->notifikasiService->notifyDisposisiCreated($disposisi);
    }

    /**
     * Tangani event pembaruan status penugasan petugas lapangan.
     */
    public function updated(DisposisiPenugasan $disposisi): void
    {
        if ($disposisi->wasChanged('status_penugasan')) {
            $this->notifikasiService->notifyDisposisiStatusChanged($disposisi, (string) $disposisi->status_penugasan);
        }
    }
}


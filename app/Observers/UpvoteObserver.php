<?php

namespace App\Observers;

use App\Models\Upvote;
use App\Services\SkorPrioritasService;
use Illuminate\Support\Facades\Log;
use Throwable;

class UpvoteObserver
{
    public function __construct(
        protected SkorPrioritasService $skorPrioritasService
    ) {}

    public function created(Upvote $upvote): void
    {
        $this->recalculateForUpvote($upvote);
    }

    public function deleted(Upvote $upvote): void
    {
        $this->recalculateForUpvote($upvote);
    }

    protected function recalculateForUpvote(Upvote $upvote): void
    {
        if (! config('infradaya.skor_prioritas.factors.upvote.enabled', false)) {
            return;
        }

        try {
            $laporan = $upvote->laporan()->with('kategori')->withCount('upvotes')->first();
            if ($laporan) {
                $this->skorPrioritasService->hitungDanSimpan($laporan);
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memperbarui skor prioritas saat upvote berubah', [
                'laporan_id' => $upvote->laporan_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

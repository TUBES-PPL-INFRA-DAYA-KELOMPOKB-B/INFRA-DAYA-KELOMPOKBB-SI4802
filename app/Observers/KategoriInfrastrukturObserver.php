<?php

namespace App\Observers;

use App\Models\KategoriInfrastruktur;
use App\Services\SkorPrioritasService;
use Illuminate\Support\Facades\Log;
use Throwable;

class KategoriInfrastrukturObserver
{
    public function __construct(
        protected SkorPrioritasService $skorPrioritasService
    ) {}

    /**
     * Hitung ulang skor prioritas laporan terkait ketika bobot atau tingkat keparahan kategori berubah (AC-42-05).
     */
    public function updated(KategoriInfrastruktur $kategori): void
    {
        if (! $kategori->wasChanged(['bobot_prioritas', 'tingkat_keparahan_default'])) {
            return;
        }

        try {
            $this->skorPrioritasService->hitungUlangUntukKategori($kategori);
        } catch (Throwable $e) {
            Log::warning('Gagal memperbarui skor prioritas laporan saat bobot kategori berubah', [
                'kategori_id' => $kategori->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pimpinan\UpdateSlaStandarRequest;
use App\Services\SlaStandarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SlaStandarController extends Controller
{
    public function __construct(
        protected SlaStandarService $slaStandarService
    ) {}

    /**
     * PBI-33: Halaman pengaturan standar target waktu SLA per kategori.
     * Rute: GET /sla/standar (Admin dapat mengubah, Pimpinan hanya baca).
     */
    // Berfungsi untuk menampilkan halaman pengaturan standar target waktu respon dan selesai SLA per kategori (PBI-33)
    public function index(): View
    {
        $kategoriList = $this->slaStandarService->getStandarList();

        return view('pimpinan.sla.standar', [
            'kategoriList' => $kategoriList,
            'canEdit' => auth()->user()?->isAdmin() ?? false,
        ]);
    }

    /**
     * PBI-33: Simpan perubahan standar target waktu SLA per kategori (khusus Admin DSDABM).
     * Rute: PUT /sla/standar
     */
    // Berfungsi untuk memvalidasi dan menyimpan perubahan standar target waktu SLA ke database (PBI-33)
    public function update(UpdateSlaStandarRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (isset($validated['standar']) && is_array($validated['standar'])) {
            $items = $validated['standar'];
        } else {
            $items = [
                $validated['kategori_id'] => [
                    'target_respon_jam' => $validated['target_respon_jam'],
                    'target_selesai_jam' => $validated['target_selesai_jam'],
                ],
            ];
        }

        $updatedCount = $this->slaStandarService->updateStandarBatch($items, (int) auth()->id());

        $message = $updatedCount > 0
            ? "Standar target waktu SLA berhasil diperbarui ({$updatedCount} kategori)."
            : 'Standar target waktu SLA tersimpan (tidak ada perubahan nilai).';

        return redirect()
            ->route('sla.standar.index')
            ->with('success', $message);
    }
}


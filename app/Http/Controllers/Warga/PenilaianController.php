<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warga\PenilaianRequest;
use App\Models\LaporanKerusakan;
use App\Services\UmpanBalikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PenilaianController extends Controller
{
    /**
     * Menampilkan halaman Penilaian hasil perbaikan (PBI-30).
     */
    public function show(LaporanKerusakan $laporan): View
    {
        Gate::authorize('view-penilaian', $laporan);

        $laporan->load([
            'kategori',
            'kelurahan.kecamatan',
            'disposisi.hasilPerbaikan',
            'umpanBalik',
        ]);

        return view('warga.penilaian.show', compact('laporan'));
    }

    /**
     * Menyimpan rating (1-5) dan ulasan tertulis ke tabel umpan_balik (one-time submission).
     */
    public function store(PenilaianRequest $request, LaporanKerusakan $laporan, UmpanBalikService $service): RedirectResponse
    {
        Gate::authorize('create-penilaian', $laporan);

        $service->simpanPenilaian($laporan, $request->user(), $request->validated());

        return redirect()
            ->route('warga.laporan.penilaian', $laporan->id)
            ->with('success', 'Penilaian hasil perbaikan berhasil dikirim. Terima kasih atas evaluasi Anda!');
    }
}


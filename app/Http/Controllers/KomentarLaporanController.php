<?php

namespace App\Http\Controllers;

use App\Http\Requests\KomentarLaporanRequest;
use App\Models\LaporanKerusakan;
use App\Services\KomentarLaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KomentarLaporanController extends Controller
{
    public function __construct(
        protected KomentarLaporanService $komentarService,
    ) {}

    /**
     * Menampilkan halaman diskusi komentar laporan multi-peran (PBI-29).
     */
    public function show(LaporanKerusakan $laporan): View
    {
        $laporan->load(['disposisi.petugas', 'kelurahan.kecamatan', 'kategori', 'komentarLaporan.user']);

        Gate::authorize('view-komentar', $laporan);

        return view('komentar.show', compact('laporan'));
    }

    /**
     * Menyimpan komentar baru pada tiket laporan yang aktif.
     */
    public function store(KomentarLaporanRequest $request, LaporanKerusakan $laporan): RedirectResponse
    {
        $laporan->loadMissing('disposisi');

        Gate::authorize('create-komentar', $laporan);

        $this->komentarService->storeKomentar(
            $laporan,
            auth()->user(),
            $request->validated('isi_komentar')
        );

        return back()->with('success', 'Komentar berhasil dikirim.');
    }
}


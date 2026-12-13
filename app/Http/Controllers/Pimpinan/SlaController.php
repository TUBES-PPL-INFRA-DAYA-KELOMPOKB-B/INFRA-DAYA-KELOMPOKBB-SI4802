<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pimpinan\SlaCapaianFilterRequest;
use App\Services\SlaCapaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SlaController extends Controller
{
    public function __construct(
        protected SlaCapaianService $slaCapaianService
    ) {}

    /**
     * PBI-31: Halaman Dashboard SLA — Grafik Capaian SLA (Admin DSDABM & Pimpinan).
     * Rute: GET /sla dan GET /pimpinan/sla
     */
    public function index(SlaCapaianFilterRequest $request): View
    {
        $validated = $request->validated();

        $periode = $this->slaCapaianService->resolvePeriode(
            periode: $validated['periode'] ?? null,
            tanggalMulai: $validated['tanggal_mulai'] ?? null,
            tanggalAkhir: $validated['tanggal_akhir'] ?? null,
        );

        $slaData = $this->slaCapaianService->getCapaianSlaData(
            start: $periode['start'],
            end: $periode['end'],
            periodeMeta: $periode,
        );

        $sortBy = $validated['sort'] ?? 'keterlambatan';
        $sortDir = $validated['dir'] ?? ($sortBy === 'kategori' ? 'asc' : 'desc');

        $tugasTerlambat = $this->slaCapaianService->getTugasTerlambat(
            sortBy: $sortBy,
            sortDir: $sortDir,
            perPage: 10,
        );

        return view('pimpinan.sla.index', [
            'slaData' => $slaData,
            'periode' => $periode,
            'slaDataEndpoint' => route('sla.data'),
            'tugasTerlambat' => $tugasTerlambat,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
        ]);
    }

    /**
     * PBI-31 (KF-31.7): Endpoint JSON data kartu & grafik capaian SLA untuk klien.
     * Rute: GET /sla/data
     */
    public function data(SlaCapaianFilterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $periode = $this->slaCapaianService->resolvePeriode(
            periode: $validated['periode'] ?? null,
            tanggalMulai: $validated['tanggal_mulai'] ?? null,
            tanggalAkhir: $validated['tanggal_akhir'] ?? null,
        );

        $slaData = $this->slaCapaianService->getCapaianSlaData(
            start: $periode['start'],
            end: $periode['end'],
            periodeMeta: $periode,
        );

        return response()->json([
            'success' => true,
            'data' => $slaData,
        ]);
    }
}

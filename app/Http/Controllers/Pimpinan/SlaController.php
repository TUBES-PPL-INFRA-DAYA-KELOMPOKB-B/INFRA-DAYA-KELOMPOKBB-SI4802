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
    // Berfungsi untuk menampilkan halaman utama Dashboard SLA: grafik capaian (PBI-31) dan tabel tugas terlambat (PBI-32)
    public function index(SlaCapaianFilterRequest $request): View
    {
        $validated = $request->validated();
        [$periode, $slaData] = $this->resolveSlaData($validated);

        $sortBy = $validated['sort'] ?? 'keterlambatan';
        $sortDir = $validated['dir'] ?? ($sortBy === 'kategori' ? 'asc' : 'desc');
        $tugasTerlambat = $this->slaCapaianService->getTugasTerlambat($sortBy, $sortDir, 10);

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
    // Berfungsi untuk mengirim data capaian SLA dalam format JSON saat filter periode diubah secara dinamis (PBI-31)
    public function data(SlaCapaianFilterRequest $request): JsonResponse
    {
        [, $slaData] = $this->resolveSlaData($request->validated());

        return response()->json([
            'success' => true,
            'data' => $slaData,
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    // Berfungsi untuk menyusun periode dan data capaian SLA yang dipakai bersama oleh index() dan data() (PBI-31)
    protected function resolveSlaData(array $validated): array
    {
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

        return [$periode, $slaData];
    }
}

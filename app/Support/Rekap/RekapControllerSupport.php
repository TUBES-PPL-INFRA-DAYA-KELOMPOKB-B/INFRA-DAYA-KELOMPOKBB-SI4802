<?php

namespace App\Support\Rekap;

use App\Services\RekapService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Helper bersama untuk logika HTTP/presentasi yang identik antara RekapController dan RekapKategoriController.
 */
class RekapControllerSupport
{
    public function __construct(
        protected RekapService $rekapService
    ) {}

    /**
     * Validasi parameter nomor halaman (?page=...).
     *
     * @return array{page: int, error: ?string}
     */
    public function validatePageNumber(Request $request): array
    {
        if (! $request->query->has('page')) {
            return ['page' => 1, 'error' => null];
        }

        $rawPage = $request->query('page');
        if (! is_scalar($rawPage) || ! preg_match('/^[1-9]\d*$/', trim((string) $rawPage))) {
            return [
                'page' => 1,
                'error' => 'Nomor halaman tidak valid. Gunakan angka halaman minimal 1.',
            ];
        }

        return ['page' => (int) trim((string) $rawPage), 'error' => null];
    }

    /**
     * Membentuk respons JSON 422 standar dari array error validasi.
     *
     * @param  array<string, string>  $errors
     */
    public function validationErrorJson(array $errors): JsonResponse
    {
        return response()->json([
            'message' => reset($errors),
            'errors' => collect($errors)->map(fn (string $msg): array => [$msg])->all(),
        ], 422);
    }

    /**
     * Mengambil periode valid sebelumnya dari hidden field atau sesi (jika valid).
     *
     * @return array{tanggal_mulai: string, tanggal_akhir: string}|null
     */
    public function resolvePreviousValidPeriod(Request $request, string $sessionKey): ?array
    {
        $applied = $this->validatePeriodPair(
            $request->query('applied_mulai'),
            $request->query('applied_akhir')
        );
        if ($applied !== null) {
            return $applied;
        }

        $sessionPeriod = $request->session()->get($sessionKey);
        if (! is_array($sessionPeriod)) {
            return null;
        }

        return $this->validatePeriodPair(
            $sessionPeriod['tanggal_mulai'] ?? null,
            $sessionPeriod['tanggal_akhir'] ?? null
        );
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}  $activePeriod
     * @return array<string, string>
     */
    public function buildPeriodeMeta(array $activePeriod, CarbonInterface $updatedAtWib): array
    {
        return [
            'tanggal_mulai' => $activePeriod['tanggal_mulai'],
            'tanggal_akhir' => $activePeriod['tanggal_akhir'],
            'label' => $this->rekapService->formatActivePeriodLabel(
                $activePeriod['tanggal_mulai'],
                $activePeriod['tanggal_akhir']
            ),
            'dasar_tanggal' => 'created_at',
            'waktu_pembaruan_wib' => $updatedAtWib->format('Y-m-d H:i:s').' WIB',
        ];
    }

    /**
     * @return array<string, int>
     */
    public function buildPaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    /**
     * Menerjemahkan filter ekspor menjadi label teks ramah cetak untuk kop PDF.
     *
     * @return array<string, string>
     */
    public function resolveFilterLabels(RekapFilterInput $filterInput): array
    {
        $options = $this->rekapService->getFilterOptions();
        $kecamatan = $filterInput->kecamatanId
            ? $options['kecamatanList']->firstWhere('id', $filterInput->kecamatanId)
            : null;
        $kategori = $filterInput->kategoriId
            ? $options['kategoriList']->firstWhere('id', $filterInput->kategoriId)
            : null;

        return [
            'periode' => $this->formatPeriodeLabel($filterInput->tanggalMulai, $filterInput->tanggalAkhir),
            'kecamatan' => $kecamatan?->nama_kecamatan ?? 'Semua Kecamatan',
            'kategori' => $kategori?->nama_kategori ?? 'Semua Kategori',
            'status' => $filterInput->status ? ucfirst(str_replace('_', ' ', $filterInput->status)) : 'Semua Status',
            'prioritas' => $filterInput->prioritas ? ucfirst($filterInput->prioritas) : 'Semua Prioritas',
        ];
    }

    /**
     * @return array{tanggal_mulai: string, tanggal_akhir: string}|null
     */
    protected function validatePeriodPair(mixed $start, mixed $end): ?array
    {
        if (! is_string($start) || ! is_string($end)) {
            return null;
        }

        $check = $this->rekapService->validatePeriodInput($start, $end, true);
        if (! $check['valid']) {
            return null;
        }

        return [
            'tanggal_mulai' => $check['tanggal_mulai'],
            'tanggal_akhir' => $check['tanggal_akhir'],
        ];
    }

    protected function formatPeriodeLabel(?string $mulai, ?string $akhir): string
    {
        if ($mulai && $akhir) {
            return "{$mulai} s.d. {$akhir}";
        }
        if ($mulai) {
            return "Mulai {$mulai}";
        }
        if ($akhir) {
            return "Hingga {$akhir}";
        }

        return 'Seluruh Periode';
    }
}

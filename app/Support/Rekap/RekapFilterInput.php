<?php

namespace App\Support\Rekap;

use App\Services\RekapService;
use Illuminate\Http\Request;

/**
 * Value Object terstruktur untuk parameter filter dan pagination Rekap Laporan.
 */
final readonly class RekapFilterInput
{
    public ?int $kecamatanId;
    public ?int $kategoriId;
    public ?string $status;
    public ?string $prioritas;
    public ?string $search;

    /**
     * @param array{kecamatan_id:?int,kategori_id:?int,status:?string,prioritas:?string,search:?string} $filters
     */
    private function __construct(
        public ?string $tanggalMulai,
        public ?string $tanggalAkhir,
        array $filters,
        public int $page,
    ) {
        $this->kecamatanId = $filters['kecamatan_id'];
        $this->kategoriId = $filters['kategori_id'];
        $this->status = $filters['status'];
        $this->prioritas = $filters['prioritas'];
        $this->search = $filters['search'];
    }

    public static function fromRequest(Request $request, ?string $tanggalMulai = null, ?string $tanggalAkhir = null, int $page = 1): self
    {
        $rawStatus = $request->query('status');
        $validStatus = is_string($rawStatus) && in_array($rawStatus, RekapService::VALID_STATUSES, true)
            ? $rawStatus
            : null;

        $kecamatanId = $request->query('kecamatan_id');
        $kategoriId = $request->query('kategori_id');
        $prioritas = $request->query('prioritas');
        $search = $request->query('search');

        return new self($tanggalMulai, $tanggalAkhir, [
            'kecamatan_id' => $kecamatanId ? (int) $kecamatanId : null,
            'kategori_id' => $kategoriId ? (int) $kategoriId : null,
            'status' => $validStatus,
            'prioritas' => is_string($prioritas) && $prioritas !== '' ? $prioritas : null,
            'search' => is_string($search) && trim($search) !== '' ? trim($search) : null,
        ], $page);
    }

    public function withPeriod(string $tanggalMulai, string $tanggalAkhir): self
    {
        return new self($tanggalMulai, $tanggalAkhir, $this->optionalArray(), $this->page);
    }

    /**
     * @return array<string, mixed>
     */
    public function optionalArray(): array
    {
        return [
            'kecamatan_id' => $this->kecamatanId,
            'kategori_id' => $this->kategoriId,
            'status' => $this->status,
            'prioritas' => $this->prioritas,
            'search' => $this->search,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toFiltersArray(): array
    {
        return array_merge([
            'tanggal_mulai' => $this->tanggalMulai,
            'tanggal_akhir' => $this->tanggalAkhir,
        ], $this->optionalArray());
    }

    /**
     * @return array<string, mixed>
     */
    public function toQueryParams(?int $overridePage = null): array
    {
        $params = [];
        if ($this->tanggalMulai !== null && $this->tanggalAkhir !== null) {
            $params['tanggal_mulai'] = $this->tanggalMulai;
            $params['tanggal_akhir'] = $this->tanggalAkhir;
        }

        foreach ($this->optionalArray() as $key => $value) {
            if ($value !== null && $value !== '') {
                $params[$key] = $value;
            }
        }

        $targetPage = $overridePage ?? $this->page;
        if ($targetPage > 1) {
            $params['page'] = $targetPage;
        }

        return $params;
    }
}

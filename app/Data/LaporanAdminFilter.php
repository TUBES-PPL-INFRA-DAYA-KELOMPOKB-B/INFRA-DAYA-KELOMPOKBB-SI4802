<?php

namespace App\Data;

class LaporanAdminFilter extends BaseFilterData
{
    protected const DEFAULT_PER_PAGE = 10;

    protected const QUERY_MAP = [
        'search' => 'search',
        'status' => 'status',
        'kategoriId' => 'kategori_id',
        'kecamatanId' => 'kecamatan_id',
        'tanggalMulai' => 'tanggal_mulai',
        'tanggalAkhir' => 'tanggal_akhir',
    ];

    public readonly ?string $search;

    public readonly ?string $status;

    public readonly ?int $kategoriId;

    public readonly ?int $kecamatanId;

    public readonly ?string $tanggalMulai;

    public readonly ?string $tanggalAkhir;

    public readonly int $perPage;

    public function __construct(array $filters = [])
    {
        $this->search = $filters['search'] ?? null;
        $this->status = $filters['status'] ?? null;
        $this->kategoriId = self::optionalInt($filters, 'kategoriId');
        $this->kecamatanId = self::optionalInt($filters, 'kecamatanId');
        $this->tanggalMulai = $filters['tanggalMulai'] ?? null;
        $this->tanggalAkhir = $filters['tanggalAkhir'] ?? null;
        $this->perPage = (int) ($filters['perPage'] ?? self::DEFAULT_PER_PAGE);
    }

    public static function fromArray(array $filters = []): self
    {
        return new self($filters);
    }

    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'status' => $this->status,
            'kategori_id' => $this->kategoriId,
            'kecamatan_id' => $this->kecamatanId,
            'tanggal_mulai' => $this->tanggalMulai,
            'tanggal_akhir' => $this->tanggalAkhir,
        ];
    }
}

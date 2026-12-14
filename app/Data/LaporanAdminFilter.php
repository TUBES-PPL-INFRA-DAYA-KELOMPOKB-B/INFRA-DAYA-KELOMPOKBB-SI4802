<?php

namespace App\Data;

use Illuminate\Http\Request;

class LaporanAdminFilter
{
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
        $this->kategoriId = isset($filters['kategoriId']) && $filters['kategoriId'] !== '' ? (int) $filters['kategoriId'] : null;
        $this->kecamatanId = isset($filters['kecamatanId']) && $filters['kecamatanId'] !== '' ? (int) $filters['kecamatanId'] : null;
        $this->tanggalMulai = $filters['tanggalMulai'] ?? null;
        $this->tanggalAkhir = $filters['tanggalAkhir'] ?? null;
        $this->perPage = (int) ($filters['perPage'] ?? 10);
    }

    public static function fromArray(array $filters = []): self
    {
        return new self($filters);
    }

    public static function fromRequest(Request $request, int $perPage = 10): self
    {
        return new self([
            'search' => $request->query('search'),
            'status' => $request->query('status'),
            'kategoriId' => $request->query('kategori_id'),
            'kecamatanId' => $request->query('kecamatan_id'),
            'tanggalMulai' => $request->query('tanggal_mulai'),
            'tanggalAkhir' => $request->query('tanggal_akhir'),
            'perPage' => $perPage,
        ]);
    }
}

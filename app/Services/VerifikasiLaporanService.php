<?php

namespace App\Services;

use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class VerifikasiLaporanService
{
    private const VALID_PRIORITAS = ['rendah', 'sedang', 'tinggi'];

    /**
     * Mengambil daftar laporan untuk antrean verifikasi admin dengan filter multi-kriteria (PBI-13 & PBI-42).
     *
     * @param  array{search?: ?string, status?: ?string, kategori_id?: ?int, kecamatan_id?: ?int, tanggal_mulai?: ?string, tanggal_akhir?: ?string, sort?: ?string}  $filters
     */
    public function getPaginatedLaporanAdmin(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $allowSort = (bool) config('infradaya.skor_prioritas.sorting.allow_sort_option', true);
        $defaultByScore = (bool) config('infradaya.skor_prioritas.sorting.default_by_score', false);
        $effectiveSort = ($filters['sort'] ?? null) ?: ($defaultByScore ? 'skor_tertinggi' : null);

        $query = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan'])
            ->withCount('upvotes');
        $this->applyAdminFilters($query, $filters);

        if ($allowSort && $effectiveSort === 'skor_tertinggi') {
            $query->orderByRaw('CASE WHEN skor_prioritas IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('skor_prioritas')
                ->orderByDesc('created_at');
        } elseif ($allowSort && $effectiveSort === 'skor_terendah') {
            $query->orderByRaw('CASE WHEN skor_prioritas IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('skor_prioritas', 'asc')
                ->orderByDesc('created_at');
        } else {
            $query->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc');
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil detail laporan kerusakan untuk keperluan verifikasi (PBI-14 & PBI-42).
     */
    public function findLaporan(int $id): LaporanKerusakan
    {
        return LaporanKerusakan::with([
            'warga',
            'kategori',
            'kelurahan.kecamatan',
            'riwayatStatus.user',
            'disposisi.petugas',
        ])->withCount('upvotes')->findOrFail($id);
    }

    /**
     * Menerima / menyetujui laporan kerusakan oleh Admin DSDABM (PBI-14).
     */
    public function setujuiLaporan(int $id, int $adminId, ?string $prioritas = 'sedang', ?string $catatan = null): LaporanKerusakan
    {
        return DB::transaction(function () use ($id, $adminId, $prioritas, $catatan) {
            $laporan = $this->lockLaporan($id);
            $this->assertMenungguVerifikasi($laporan, 'disetujui');

            $prio = $prioritas ?: ($laporan->prioritas ?: 'sedang');
            $laporan->update([
                'status' => 'diproses',
                'prioritas' => $prio,
                'alasan_penolakan' => null,
            ]);

            $this->recordRiwayat(
                $laporan,
                $adminId,
                'diproses',
                $this->buildApprovalNote($prioritas, $prio, $catatan)
            );

            return $laporan;
        });
    }

    /**
     * Menolak laporan kerusakan oleh Admin DSDABM dengan alasan konkret (PBI-14).
     */
    public function tolakLaporan(int $id, int $adminId, string $alasan): LaporanKerusakan
    {
        return DB::transaction(function () use ($id, $adminId, $alasan) {
            $laporan = $this->lockLaporan($id);
            $this->assertMenungguVerifikasi($laporan, 'ditolak');

            $laporan->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
            ]);

            $this->recordRiwayat(
                $laporan,
                $adminId,
                'ditolak',
                "Laporan ditolak oleh Admin DSDABM. Alasan: {$alasan}"
            );

            return $laporan;
        });
    }

    /**
     * Memperbarui tingkat prioritas penanganan laporan kerusakan aktif (PBI-15).
     */
    public function updatePrioritasLaporan(int $id, int $adminId, string $prioritas): LaporanKerusakan
    {
        $normalized = strtolower($prioritas);
        if (! in_array($normalized, self::VALID_PRIORITAS, true)) {
            throw new \InvalidArgumentException('Tingkat prioritas harus salah satu dari: Rendah, Sedang, atau Tinggi.');
        }

        return DB::transaction(function () use ($id, $adminId, $prioritas, $normalized) {
            $laporan = $this->lockLaporan($id);

            // Tolak perubahan prioritas jika laporan sudah selesai atau ditolak (AC02-11)
            if (in_array($laporan->status, ['selesai', 'ditolak'], true)) {
                throw new \InvalidArgumentException('Laporan yang sudah berstatus Selesai atau Ditolak tidak dapat diubah prioritasnya.');
            }

            $laporan->update(['prioritas' => $normalized]);

            $this->recordRiwayat(
                $laporan,
                $adminId,
                $laporan->status,
                'Tingkat prioritas penanganan diperbarui menjadi: '.ucfirst($prioritas).'.'
            );

            return $laporan;
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyAdminFilters(Builder $query, array $filters): void
    {
        $search = $filters['search'] ?? null;
        $status = $filters['status'] ?? null;
        $kategoriId = $filters['kategori_id'] ?? null;
        $kecamatanId = $filters['kecamatan_id'] ?? null;
        $tanggalMulai = $filters['tanggal_mulai'] ?? null;
        $tanggalAkhir = $filters['tanggal_akhir'] ?? null;

        $query
            ->when($search, function (Builder $q, string $keyword) {
                $q->where(function (Builder $inner) use ($keyword) {
                    $inner->where('nomor_tiket', 'like', "%{$keyword}%")
                        ->orWhere('judul', 'like', "%{$keyword}%")
                        ->orWhereHas('warga', fn (Builder $uq) => $uq->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->when($status, fn (Builder $q, string $st) => $q->where('status', $st))
            ->when($kategoriId, fn (Builder $q, int $katId) => $q->where('kategori_id', $katId))
            ->when($kecamatanId, fn (Builder $q, int $kecId) => $q->whereHas('kelurahan', fn (Builder $kq) => $kq->where('kecamatan_id', $kecId)))
            ->when($tanggalMulai, fn (Builder $q, string $mulai) => $q->whereDate('created_at', '>=', $mulai))
            ->when($tanggalAkhir, fn (Builder $q, string $akhir) => $q->whereDate('created_at', '<=', $akhir));
    }

    private function lockLaporan(int $id): LaporanKerusakan
    {
        return LaporanKerusakan::lockForUpdate()->findOrFail($id);
    }

    private function assertMenungguVerifikasi(LaporanKerusakan $laporan, string $aksi): void
    {
        if ($laporan->status !== 'menunggu_verifikasi') {
            throw new \InvalidArgumentException("Hanya laporan dengan status Menunggu Verifikasi yang dapat {$aksi}.");
        }
    }

    private function buildApprovalNote(?string $prioritasInput, string $resolvedPrioritas, ?string $catatan): string
    {
        $keterangan = 'Laporan disetujui oleh Admin DSDABM.';
        if ($prioritasInput) {
            $keterangan .= ' Prioritas ditetapkan: '.ucfirst($resolvedPrioritas).'.';
        }
        if ($catatan) {
            $keterangan .= " Catatan verifikator: {$catatan}";
        }

        return $keterangan;
    }

    private function recordRiwayat(LaporanKerusakan $laporan, int $adminId, string $status, string $keterangan): void
    {
        RiwayatStatus::create([
            'laporan_id' => $laporan->id,
            'user_id' => $adminId,
            'status' => $status,
            'keterangan' => $keterangan,
        ]);
    }
}


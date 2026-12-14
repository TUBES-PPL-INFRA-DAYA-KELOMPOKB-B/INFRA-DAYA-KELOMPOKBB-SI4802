<?php

namespace App\Services;

use App\Data\LaporanAdminFilter;
use App\Data\PersetujuanLaporanData;
use App\Models\KategoriInfrastruktur;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanService
{
    public function __construct(
        protected ?VerifikasiLaporanService $verifikasiService = null
    ) {
        $this->verifikasiService ??= new VerifikasiLaporanService();
    }

    /**
     * Generate format nomor tiket unik: INFRA-YYYYMMDD-XXXX
     */
    public function generateNomorTiket(): string
    {
        $prefix = 'INFRA-'.Carbon::now()->format('Ymd').'-';

        return DB::transaction(function () use ($prefix) {
            $lastTicket = LaporanKerusakan::where('nomor_tiket', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderBy('nomor_tiket', 'desc')
                ->value('nomor_tiket');

            $nextSeq = $lastTicket ? ((int) substr($lastTicket, -4)) + 1 : 1;

            return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Mengambil daftar laporan yang diajukan oleh seorang warga (PBI-26).
     */
    public function getPaginatedLaporanWarga(int $wargaId, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        $validStatuses = ['menunggu_verifikasi', 'diproses', 'selesai', 'ditolak'];
        $filteredStatus = in_array($status, $validStatuses, true) ? $status : null;

        $query = LaporanKerusakan::with(['kelurahan.kecamatan', 'kategori']);

        if (\Illuminate\Support\Facades\Schema::hasTable('upvotes') && method_exists(LaporanKerusakan::class, 'upvotes')) {
            $query->withCount('upvotes')
                ->withExists(['upvotes as user_has_upvoted' => fn ($q) => $q->where('warga_id', $wargaId)]);
        }

        return $query
            ->where('warga_id', $wargaId)
            ->when($filteredStatus, fn ($query, $st) => $query->where('status', $st))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengecek apakah warga pernah mengajukan minimal satu laporan (PBI-26).
     */
    public function hasLaporanWarga(int $wargaId): bool
    {
        return LaporanKerusakan::where('warga_id', $wargaId)->exists();
    }

    public function createLaporan(int $wargaId, array $data, UploadedFile $foto): LaporanKerusakan
    {
        $filename = Str::random(40).'.'.$foto->getClientOriginalExtension();
        $path = $foto->storeAs('laporan/sebelum', $filename, 'public');

        try {
            return $this->storeWithTicketRetry($wargaId, $data, $path);
        } catch (\Throwable $e) {
            $this->cleanupPublicPhoto($path);
            throw $e;
        }
    }

    public function updateLaporan(LaporanKerusakan $laporan, array $data, ?UploadedFile $foto = null): LaporanKerusakan
    {
        if (! $laporan->canBeModifiedByWarga()) {
            throw new \DomainException('Laporan kerusakan tidak dapat diubah karena status bukan menunggu verifikasi.');
        }

        return DB::transaction(function () use ($laporan, $data, $foto) {
            $fotoPath = $this->replaceBeforePhoto($laporan, $foto);
            $deskripsi = $this->formatDeskripsiWithPatokan(
                $data['deskripsi_kondisi'],
                $data['patokan_lokasi'] ?? null
            );

            $laporan->update([
                'kelurahan_id' => $data['kelurahan_id'] ?? $laporan->kelurahan_id,
                'kategori_id' => $data['kategori_id'],
                'judul' => $data['judul'],
                'deskripsi_kondisi' => $deskripsi,
                'latitude' => (float) $data['latitude'],
                'longitude' => (float) $data['longitude'],
                'foto_bukti_sebelum' => $fotoPath,
            ]);

            $this->recordStatusHistory(
                $laporan->id,
                $laporan->warga_id,
                $laporan->status,
                'Data laporan dan titik koordinat diperbarui oleh pelapor.'
            );

            return $laporan;
        });
    }

    /**
     * Membatalkan pengajuan laporan oleh pelapor (PBI-9).
     */
    public function cancelLaporan(LaporanKerusakan $laporan, string $alasanPembatalan, ?int $userId = null): LaporanKerusakan
    {
        if (! $laporan->canBeCancelledByWarga()) {
            throw new \DomainException('Laporan kerusakan tidak dapat dibatalkan karena status bukan menunggu verifikasi.');
        }

        return DB::transaction(function () use ($laporan, $alasanPembatalan, $userId) {
            if ($laporan->foto_bukti_sebelum) {
                FileUploadService::deletePublicFile($laporan->foto_bukti_sebelum);
            }

            $alasan = trim($alasanPembatalan);
            $laporan->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => $alasan,
            ]);

            $this->recordStatusHistory(
                $laporan->id,
                $userId ?? $laporan->warga_id,
                'dibatalkan',
                'Laporan dibatalkan oleh pelapor. Alasan: '.$alasan
            );

            return $laporan;
        });
    }

    public function deleteLaporan(LaporanKerusakan $laporan, ?string $alasan = null, ?int $userId = null): bool
    {
        $this->cancelLaporan($laporan, $alasan ?? 'Dibatalkan oleh pelapor.', $userId);

        return true;
    }

    /**
     * Mengambil daftar laporan untuk antrean verifikasi admin dengan filter multi-kriteria (PBI-13).
     */
    public function getPaginatedLaporanAdmin(?LaporanAdminFilter $filter = null): LengthAwarePaginator
    {
        $filter ??= new LaporanAdminFilter;
        $query = LaporanKerusakan::with(['warga', 'kategori', 'kelurahan.kecamatan']);

        $this->applyAdminSearchFilter($query, $filter->search);
        $this->applyAdminAttributeFilters($query, $filter);
        $this->applyAdminDateFilters($query, $filter->tanggalMulai, $filter->tanggalAkhir);

        return $query
            ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->paginate($filter->perPage)
            ->withQueryString();
    }

    /**
     * PBI-14: Delegasi detail laporan kerusakan untuk keperluan verifikasi.
     */
    public function findLaporan(int $id): LaporanKerusakan
    {
        return $this->verifikasiService->findLaporan($id);
    }

    /**
     * Menerima / menyetujui laporan kerusakan oleh Admin DSDABM (PBI-14).
     */
    public function setujuiLaporan(int $id, int $adminId, ?PersetujuanLaporanData $data = null): LaporanKerusakan
    {
        $data ??= new PersetujuanLaporanData;

        return DB::transaction(function () use ($id, $adminId, $data) {
            $laporan = $this->lockPendingVerificationLaporan($id, 'disetujui');
            $prio = $data->prioritas ?: ($laporan->prioritas ?: 'sedang');

            $laporan->update([
                'status' => 'diproses',
                'prioritas' => $prio,
                'alasan_penolakan' => null,
            ]);

            $this->recordStatusHistory(
                $laporan->id,
                $adminId,
                'diproses',
                $this->buildApprovalNote($data, $prio)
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
            $laporan = $this->lockPendingVerificationLaporan($id, 'ditolak');

            $laporan->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
            ]);

            $this->recordStatusHistory(
                $laporan->id,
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
        $normalizedPrioritas = strtolower($prioritas);
        if (! in_array($normalizedPrioritas, ['rendah', 'sedang', 'tinggi'], true)) {
            throw new \InvalidArgumentException('Tingkat prioritas harus salah satu dari: Rendah, Sedang, atau Tinggi.');
        }

        return DB::transaction(function () use ($id, $adminId, $normalizedPrioritas, $prioritas) {
            $laporan = LaporanKerusakan::lockForUpdate()->findOrFail($id);

            // Tolak perubahan prioritas jika laporan sudah selesai atau ditolak (AC02-11)
            if ($laporan->isClosed()) {
                throw new \InvalidArgumentException('Laporan yang sudah berstatus Selesai atau Ditolak tidak dapat diubah prioritasnya.');
            }

            $laporan->update(['prioritas' => $normalizedPrioritas]);

            $this->recordStatusHistory(
                $laporan->id,
                $adminId,
                $laporan->status,
                'Tingkat prioritas penanganan diperbarui menjadi: '.ucfirst($prioritas).'.'
            );

            return $laporan;
        });
    }

    protected function storeWithTicketRetry(int $wargaId, array $data, string $path): LaporanKerusakan
    {
        // Retry hingga 3 kali jika terjadi race condition nomor_tiket duplikat saat concurrent insert (AC06-01)
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(function () use ($wargaId, $data, $path) {
                    $laporan = LaporanKerusakan::create($this->buildCreatePayload($wargaId, $data, $path));

                    $this->recordStatusHistory(
                        $laporan->id,
                        $wargaId,
                        'menunggu_verifikasi',
                        'Laporan kerusakan berhasil diajukan oleh pelapor.'
                    );

                    return $laporan;
                });
            } catch (QueryException $e) {
                if ($attempt === 3 || (string) $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor tiket unik laporan.');
    }

    protected function buildCreatePayload(int $wargaId, array $data, string $path): array
    {
        // PBI-11 (KF-11.4): Nilai awal prioritas laporan diisi dengan tingkat keparahan default kategori
        $kategori = KategoriInfrastruktur::find($data['kategori_id']);

        return [
            'nomor_tiket' => $this->generateNomorTiket(),
            'warga_id' => $wargaId,
            'kelurahan_id' => $data['kelurahan_id'] ?? Kelurahan::value('id'),
            'kategori_id' => $data['kategori_id'],
            'judul' => $data['judul'],
            'deskripsi_kondisi' => $this->formatDeskripsiWithPatokan(
                $data['deskripsi_kondisi'],
                $data['patokan_lokasi'] ?? null
            ),
            'latitude' => (float) ($data['latitude'] ?? -6.91746400),
            'longitude' => (float) ($data['longitude'] ?? 107.61912300),
            'foto_bukti_sebelum' => $path,
            'status' => 'menunggu_verifikasi',
            'prioritas' => $kategori?->tingkat_keparahan_default ?? 'sedang',
        ];
    }

    protected function formatDeskripsiWithPatokan(string $deskripsi, ?string $patokanLokasi): string
    {
        if (! empty($patokanLokasi) && ! str_contains($deskripsi, $patokanLokasi)) {
            return $deskripsi."\n[Patokan Lokasi: ".trim($patokanLokasi).']';
        }

        return $deskripsi;
    }

    protected function replaceBeforePhoto(LaporanKerusakan $laporan, ?UploadedFile $foto): string
    {
        if (! $foto) {
            return $laporan->foto_bukti_sebelum;
        }

        if ($laporan->foto_bukti_sebelum) {
            FileUploadService::deletePublicFile($laporan->foto_bukti_sebelum);
        }

        return FileUploadService::storePublicFile($foto, 'laporan/sebelum');
    }

    protected function cleanupPublicPhoto(string $path): void
    {
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function lockPendingVerificationLaporan(int $id, string $actionVerb): LaporanKerusakan
    {
        $laporan = LaporanKerusakan::lockForUpdate()->findOrFail($id);
        $laporan->ensurePendingVerification($actionVerb);

        return $laporan;
    }

    protected function buildApprovalNote(PersetujuanLaporanData $data, string $effectivePrioritas): string
    {
        $keterangan = 'Laporan disetujui oleh Admin DSDABM.';

        if ($data->prioritas) {
            $keterangan .= ' Prioritas ditetapkan: '.ucfirst($effectivePrioritas).'.';
        }

        if ($data->catatan) {
            $keterangan .= " Catatan verifikator: {$data->catatan}";
        }

        return $keterangan;
    }

    protected function recordStatusHistory(int $laporanId, int $userId, string $status, string $keterangan): void
    {
        RiwayatStatus::create([
            'laporan_id' => $laporanId,
            'user_id' => $userId,
            'status' => $status,
            'keterangan' => $keterangan,
        ]);
    }

    protected function applyAdminSearchFilter(Builder $query, ?string $search): void
    {
        if (! $search) {
            return;
        }

        $query->where(function (Builder $q) use ($search) {
            $q->where('nomor_tiket', 'like', "%{$search}%")
                ->orWhere('judul', 'like', "%{$search}%")
                ->orWhereHas('warga', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%"));
        });
    }

    protected function applyAdminAttributeFilters(Builder $query, LaporanAdminFilter $filter): void
    {
        if ($filter->status) {
            $query->where('status', $filter->status);
        }

        if ($filter->kategoriId) {
            $query->where('kategori_id', $filter->kategoriId);
        }

        if ($filter->kecamatanId) {
            $kecamatanId = $filter->kecamatanId;
            $query->whereHas('kelurahan', fn (Builder $kq) => $kq->where('kecamatan_id', $kecamatanId));
        }
    }

    protected function applyAdminDateFilters(Builder $query, ?string $tanggalMulai, ?string $tanggalAkhir): void
    {
        if ($tanggalMulai) {
            $query->whereDate('created_at', '>=', $tanggalMulai);
        }

        if ($tanggalAkhir) {
            $query->whereDate('created_at', '<=', $tanggalAkhir);
        }
    }
}
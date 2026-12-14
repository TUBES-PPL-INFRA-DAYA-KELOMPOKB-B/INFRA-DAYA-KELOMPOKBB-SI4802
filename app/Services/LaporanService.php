<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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
            // Retry hingga 3 kali jika terjadi race condition nomor_tiket duplikat saat concurrent insert (AC06-01)
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                try {
                    return $this->persistCreatedLaporan($wargaId, $data, $path);
                } catch (\Illuminate\Database\QueryException $e) {
                    if ($attempt === 3 || (string) $e->getCode() !== '23000') {
                        throw $e;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Bersihkan file foto dari storage jika database gagal menulis (TC07-10)
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        throw new \RuntimeException('Gagal membuat nomor tiket unik laporan.');
    }

    public function updateLaporan(LaporanKerusakan $laporan, array $data, ?UploadedFile $foto = null): LaporanKerusakan
    {
        if (! $laporan->canBeModifiedByWarga()) {
            throw new \DomainException('Laporan kerusakan tidak dapat diubah karena status bukan menunggu verifikasi.');
        }

        return DB::transaction(function () use ($laporan, $data, $foto) {
            $fotoPath = $laporan->foto_bukti_sebelum;
            if ($foto) {
                if ($fotoPath) {
                    FileUploadService::deletePublicFile($fotoPath);
                }
                $fotoPath = FileUploadService::storePublicFile($foto, 'laporan/sebelum');
            }

            $laporan->update([
                'kelurahan_id' => $data['kelurahan_id'] ?? $laporan->kelurahan_id,
                'kategori_id' => $data['kategori_id'],
                'judul' => $data['judul'],
                'deskripsi_kondisi' => $this->appendPatokanLokasi($data['deskripsi_kondisi'], $data['patokan_lokasi'] ?? null),
                'latitude' => (float) $data['latitude'],
                'longitude' => (float) $data['longitude'],
                'foto_bukti_sebelum' => $fotoPath,
            ]);

            $this->recordRiwayat(
                $laporan,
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

            $this->recordRiwayat(
                $laporan,
                'Laporan dibatalkan oleh pelapor. Alasan: '.$alasan,
                $userId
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
     * PBI-13: Delegasi daftar laporan antrean verifikasi admin dengan parameter filter terstruktur.
     *
     * @param  array{search?: ?string, status?: ?string, kategori_id?: ?int, kecamatan_id?: ?int, tanggal_mulai?: ?string, tanggal_akhir?: ?string}  $filters
     */
    public function getPaginatedLaporanAdmin(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->verifikasiService->getPaginatedLaporanAdmin($filters, $perPage);
    }

    /**
     * PBI-14: Delegasi detail laporan kerusakan untuk keperluan verifikasi.
     */
    public function findLaporan(int $id): LaporanKerusakan
    {
        return $this->verifikasiService->findLaporan($id);
    }

    /**
     * PBI-14: Delegasi aksi terima / setujui laporan kerusakan.
     */
    public function setujuiLaporan(int $id, int $adminId, ?string $prioritas = 'sedang', ?string $catatan = null): LaporanKerusakan
    {
        return $this->verifikasiService->setujuiLaporan($id, $adminId, $prioritas, $catatan);
    }

    /**
     * PBI-14: Delegasi aksi tolak laporan kerusakan.
     */
    public function tolakLaporan(int $id, int $adminId, string $alasan): LaporanKerusakan
    {
        return $this->verifikasiService->tolakLaporan($id, $adminId, $alasan);
    }

    /**
     * PBI-15: Delegasi pembaruan tingkat prioritas penanganan laporan aktif.
     */
    public function updatePrioritasLaporan(int $id, int $adminId, string $prioritas): LaporanKerusakan
    {
        return $this->verifikasiService->updatePrioritasLaporan($id, $adminId, $prioritas);
    }

    private function persistCreatedLaporan(int $wargaId, array $data, string $path): LaporanKerusakan
    {
        return DB::transaction(function () use ($wargaId, $data, $path) {
            // PBI-11 (KF-11.4): Nilai awal prioritas laporan diisi dengan tingkat keparahan default kategori
            $kategori = KategoriInfrastruktur::find($data['kategori_id']);

            $laporan = LaporanKerusakan::create([
                'nomor_tiket' => $this->generateNomorTiket(),
                'warga_id' => $wargaId,
                'kelurahan_id' => $data['kelurahan_id'] ?? Kelurahan::value('id'),
                'kategori_id' => $data['kategori_id'],
                'judul' => $data['judul'],
                'deskripsi_kondisi' => $this->appendPatokanLokasi($data['deskripsi_kondisi'], $data['patokan_lokasi'] ?? null),
                'latitude' => (float) ($data['latitude'] ?? -6.91746400),
                'longitude' => (float) ($data['longitude'] ?? 107.61912300),
                'foto_bukti_sebelum' => $path,
                'status' => 'menunggu_verifikasi',
                'prioritas' => $kategori?->tingkat_keparahan_default ?? 'sedang',
            ]);

            $this->recordRiwayat(
                $laporan,
                'Laporan kerusakan berhasil diajukan oleh pelapor.',
                $wargaId
            );

            return $laporan;
        });
    }

    private function appendPatokanLokasi(string $deskripsi, ?string $patokanLokasi): string
    {
        if (! empty($patokanLokasi) && ! str_contains($deskripsi, $patokanLokasi)) {
            return $deskripsi."\n[Patokan Lokasi: ".trim($patokanLokasi).']';
        }

        return $deskripsi;
    }

    private function recordRiwayat(LaporanKerusakan $laporan, string $keterangan, ?int $userId = null): void
    {
        RiwayatStatus::create([
            'laporan_id' => $laporan->id,
            'user_id' => $userId ?? (int) $laporan->warga_id,
            'status' => $laporan->status,
            'keterangan' => $keterangan,
        ]);
    }
}

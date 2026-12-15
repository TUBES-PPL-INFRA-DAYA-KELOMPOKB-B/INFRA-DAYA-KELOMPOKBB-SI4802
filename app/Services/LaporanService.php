<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanService
{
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

        if (Schema::hasTable('upvotes') && method_exists(LaporanKerusakan::class, 'upvotes')) {
            $query->withCount('upvotes')
                ->withExists(['upvotes as user_has_upvoted' => fn ($q) => $q->where('warga_id', $wargaId)]);
        }

        if ($filteredStatus !== null) {
            $query->where('status', $filteredStatus);
        }

        // Isolasi data milik warga aktif + pertahankan query string filter saat pindah halaman
        return $query
            ->where('warga_id', $wargaId)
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

            $this->recordStatusHistory(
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

    protected function storeWithTicketRetry(int $wargaId, array $data, string $path): LaporanKerusakan
    {
        // Retry hingga 3 kali jika terjadi race condition nomor_tiket duplikat saat concurrent insert (AC06-01)
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(function () use ($wargaId, $data, $path) {
                    $laporan = LaporanKerusakan::create($this->buildCreatePayload($wargaId, $data, $path));

                    $this->recordStatusHistory(
                        $laporan,
                        'Laporan kerusakan berhasil diajukan oleh pelapor.',
                        $wargaId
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

    protected function recordStatusHistory(LaporanKerusakan $laporan, string $keterangan, ?int $userId = null): void
    {
        RiwayatStatus::create([
            'laporan_id' => $laporan->id,
            'user_id' => $userId ?? (int) $laporan->warga_id,
            'status' => $laporan->status,
            'keterangan' => $keterangan,
        ]);
    }
}

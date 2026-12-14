<?php

namespace App\Services;

use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use App\Models\UmpanBalik;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UmpanBalikService
{
    /**
     * Simpan umpan balik dan rating warga untuk laporan berstatus selesai.
     *
     * @param  array{rating: int, komentar?: string|null, kecepatan_penanganan?: int|null, kualitas_perbaikan?: int|null}  $data
     *
     * @throws ValidationException
     */
    public function kirimUmpanBalik(LaporanKerusakan $laporan, User $warga, array $data): UmpanBalik
    {
        $this->validateEvaluasiEligibility($laporan, $warga);

        return DB::transaction(function () use ($laporan, $warga, $data) {
            $skor = (int) ($data['skor_rating'] ?? $data['rating']);
            $ulasanRaw = $data['ulasan'] ?? $data['komentar'] ?? null;
            $ulasan = $ulasanRaw !== null ? trim(strip_tags((string) $ulasanRaw)) : null;
            $ulasanClean = $ulasan === '' ? null : $ulasan;

            $payload = [
                'laporan_id' => $laporan->id,
                'warga_id' => $warga->id,
                'rating' => $skor,
                'ulasan' => $ulasanClean,
                'komentar' => $ulasanClean,
                'is_tampil_publik' => true,
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('umpan_balik', 'skor_rating')) {
                $payload['skor_rating'] = $skor;
                $payload['kecepatan_penanganan'] = $this->nullableInt($data['kecepatan_penanganan'] ?? null);
                $payload['kualitas_perbaikan'] = $this->nullableInt($data['kualitas_perbaikan'] ?? null);
            }

            $umpanBalik = UmpanBalik::create($payload);

            $this->recordEvaluasiRiwayat(
                $laporan->id,
                $warga->id,
                'Warga memberikan evaluasi kepuasan: '.$skor.' bintang'.($umpanBalik->ulasan ? ' ("'.$umpanBalik->ulasan.'")' : '')
            );

            return $umpanBalik;
        });
    }

    /**
     * Simpan penilaian hasil perbaikan (PBI-30) dengan aturan one-time submission.
     *
     * @param  array{rating: int, ulasan: string}  $data
     *
     * @throws ValidationException
     */
    public function simpanPenilaian(LaporanKerusakan $laporan, User $warga, array $data): UmpanBalik
    {
        $this->validateEvaluasiEligibility($laporan, $warga);

        return DB::transaction(function () use ($laporan, $warga, $data) {
            $ulasan = trim((string) $data['ulasan']);

            $umpanBalik = UmpanBalik::create([
                'laporan_id' => $laporan->id,
                'warga_id' => $warga->id,
                'rating' => (int) $data['rating'],
                'ulasan' => $ulasan,
                'komentar' => $ulasan,
                'is_tampil_publik' => true,
            ]);

            $this->recordEvaluasiRiwayat(
                $laporan->id,
                $warga->id,
                'Warga memberikan penilaian hasil perbaikan: '.$umpanBalik->rating.' bintang ("'.$ulasan.'")'
            );

            return $umpanBalik;
        });
    }

    /**
     * Validasi kepemilikan tiket, status selesai, dan aturan one-time submission (1:1).
     *
     * @throws ValidationException
     */
    private function validateEvaluasiEligibility(LaporanKerusakan $laporan, User $warga): void
    {
        if ((int) $laporan->warga_id !== (int) $warga->id) {
            throw ValidationException::withMessages([
                'laporan' => 'Anda tidak memiliki hak akses untuk memberikan penilaian pada laporan ini.',
            ]);
        }

        if ($laporan->status !== 'selesai') {
            throw ValidationException::withMessages([
                'status' => 'Penilaian hanya dapat diberikan pada laporan yang telah berstatus Selesai.',
            ]);
        }

        if ($laporan->umpanBalik()->exists()) {
            throw ValidationException::withMessages([
                'rating' => 'Penilaian untuk tiket ini sudah pernah dikirim sebelumnya (1 kali per tiket).',
            ]);
        }
    }

    private function recordEvaluasiRiwayat(int $laporanId, int $wargaId, string $keterangan): void
    {
        RiwayatStatus::create([
            'laporan_id' => $laporanId,
            'user_id' => $wargaId,
            'status' => 'selesai',
            'keterangan' => $keterangan,
            'created_at' => now(),
        ]);
    }

    private function nullableInt(mixed $value): ?int
    {
        return ($value !== null && $value !== '') ? (int) $value : null;
    }
}

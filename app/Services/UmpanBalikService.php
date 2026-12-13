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
        // 1. Otorisasi kepemilikan laporan
        if ((int) $laporan->warga_id !== (int) $warga->id) {
            throw ValidationException::withMessages([
                'laporan' => 'Anda tidak memiliki hak akses untuk memberikan evaluasi pada laporan ini.',
            ]);
        }

        // 2. Validasi status laporan harus selesai
        if ($laporan->status !== 'selesai') {
            throw ValidationException::withMessages([
                'status' => 'Evaluasi hanya dapat diberikan pada laporan perbaikan yang telah tuntas diselesaikan.',
            ]);
        }

        // 3. Validasi bahwa laporan belum pernah dinilai sebelumnya (1 kali evaluasi)
        if ($laporan->umpanBalik()->exists()) {
            throw ValidationException::withMessages([
                'rating' => 'Laporan ini sudah pernah Anda berikan penilaian kepuasan sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $warga, $data) {
            $skor = (int) ($data['skor_rating'] ?? $data['rating']);
            $ulasanRaw = $data['ulasan'] ?? $data['komentar'] ?? null;
            $ulasan = $ulasanRaw !== null ? trim(strip_tags((string) $ulasanRaw)) : null;

            $umpanBalik = UmpanBalik::create([
                'laporan_id' => $laporan->id,
                'warga_id' => $warga->id,
                'skor_rating' => $skor,
                'ulasan' => $ulasan === '' ? null : $ulasan,
                'rating' => $skor,
                'komentar' => $ulasan === '' ? null : $ulasan,
                'kecepatan_penanganan' => isset($data['kecepatan_penanganan']) && $data['kecepatan_penanganan'] !== '' ? (int) $data['kecepatan_penanganan'] : null,
                'kualitas_perbaikan' => isset($data['kualitas_perbaikan']) && $data['kualitas_perbaikan'] !== '' ? (int) $data['kualitas_perbaikan'] : null,
                'is_tampil_publik' => true,
            ]);

            // Catat ke riwayat jejak audit
            RiwayatStatus::create([
                'laporan_id' => $laporan->id,
                'user_id' => $warga->id,
                'status' => 'selesai',
                'keterangan' => 'Warga memberikan evaluasi kepuasan: '.$umpanBalik->skor_rating.' bintang'.($umpanBalik->ulasan ? ' ("'.$umpanBalik->ulasan.'")' : ''),
                'created_at' => now(),
            ]);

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

            RiwayatStatus::create([
                'laporan_id' => $laporan->id,
                'user_id' => $warga->id,
                'status' => 'selesai',
                'keterangan' => 'Warga memberikan penilaian hasil perbaikan: '.$umpanBalik->rating.' bintang ("'.$ulasan.'")',
                'created_at' => now(),
            ]);

            return $umpanBalik;
        });
    }
}

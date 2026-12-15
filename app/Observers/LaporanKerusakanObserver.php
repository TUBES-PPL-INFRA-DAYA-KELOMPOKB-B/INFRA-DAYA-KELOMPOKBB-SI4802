<?php

namespace App\Observers;

use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\SkorPrioritasService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LaporanKerusakanObserver
{
    public function __construct(
        protected SkorPrioritasService $skorPrioritasService
    ) {}

    /**
     * FR22-01 / PBI-28 & PBI-42: Buat notifikasi Admin DSDABM dan hitung skor prioritas awal saat laporan baru dibuat.
     */
    public function created(LaporanKerusakan $laporan): void
    {
        $admins = User::where('role', 'admin')
            ->where('is_active', true)
            ->get(['id']);

        $hasTipeColumn = Schema::hasColumn('notifikasi', 'tipe');

        foreach ($admins as $admin) {
            if ($hasTipeColumn) {
                Notifikasi::create([
                    'user_id' => $admin->id,
                    'tipe' => Notifikasi::TIPE_ADUAN_BARU,
                    'judul' => 'Aduan Baru Masuk',
                    'pesan' => "Aduan baru {$laporan->nomor_tiket}: \"{$laporan->judul}\" menunggu verifikasi.",
                    'tautan' => route('admin.verifikasi.show', $laporan->id, false),
                    'status' => Notifikasi::STATUS_BELUM_DIBACA,
                ]);
            } else {
                Notifikasi::create([
                    'user_id' => $admin->id,
                    'laporan_id' => $laporan->id,
                    'nomor_tiket' => $laporan->nomor_tiket,
                    'judul' => 'Aduan Baru Masuk',
                    'pesan' => "Aduan baru {$laporan->nomor_tiket}: \"{$laporan->judul}\" menunggu verifikasi.",
                    'status_laporan' => $laporan->status ?? 'menunggu_verifikasi',
                    'read_at' => null,
                ]);
            }
        }

        try {
            $this->skorPrioritasService->hitungDanSimpan($laporan);
        } catch (Throwable $e) {
            Log::warning('Gagal menghitung skor awal pada observer laporan baru', [
                'laporan_id' => $laporan->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * FR22-02 / PBI-28: Buat notifikasi untuk Warga pelapor saat status laporan berubah.
     */
    public function updated(LaporanKerusakan $laporan): void
    {
        if (! $laporan->wasChanged('status') || ! $laporan->warga_id) {
            return;
        }

        if (! Schema::hasColumn('notifikasi', 'tipe')) {
            app(NotifikasiService::class)->notifyStatusChanged($laporan, (string) $laporan->status);

            return;
        }

        $statusLabels = [
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];

        if (! array_key_exists($laporan->status, $statusLabels)) {
            return;
        }

        $label = $statusLabels[$laporan->status];

        Notifikasi::create([
            'user_id' => $laporan->warga_id,
            'tipe' => Notifikasi::TIPE_LAPORAN_STATUS,
            'judul' => 'Status Laporan Berubah',
            'pesan' => "Status laporan {$laporan->nomor_tiket} (\"{$laporan->judul}\") berubah menjadi {$label}.",
            'tautan' => route('warga.laporan.show', $laporan->id, false),
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
    }
}

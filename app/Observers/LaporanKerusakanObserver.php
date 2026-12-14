<?php

namespace App\Observers;

use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Support\Facades\Schema;

class LaporanKerusakanObserver
{
    /**
     * FR22-01 / PBI-28: Buat notifikasi untuk setiap Admin DSDABM saat laporan baru dibuat.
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

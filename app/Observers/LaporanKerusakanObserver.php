<?php

namespace App\Observers;

use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;

class LaporanKerusakanObserver
{
    /**
     * FR22-01: Buat notifikasi untuk setiap Admin DSDABM saat laporan baru dibuat.
     */
    public function created(LaporanKerusakan $laporan): void
    {
        $admins = User::where('role', 'admin')
            ->where('is_active', true)
            ->get(['id']);

        foreach ($admins as $admin) {
            Notifikasi::create([
                'user_id' => $admin->id,
                'tipe' => Notifikasi::TIPE_ADUAN_BARU,
                'judul' => 'Aduan Baru Masuk',
                'pesan' => "Aduan baru {$laporan->nomor_tiket}: \"{$laporan->judul}\" menunggu verifikasi.",
                'tautan' => route('admin.verifikasi.show', $laporan->id, false),
                'status' => Notifikasi::STATUS_BELUM_DIBACA,
            ]);
        }
    }

    /**
     * FR22-02: Buat notifikasi untuk Warga pelapor saat status laporan berubah.
     */
    public function updated(LaporanKerusakan $laporan): void
    {
        if (! $laporan->wasChanged('status') || ! $laporan->warga_id) {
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

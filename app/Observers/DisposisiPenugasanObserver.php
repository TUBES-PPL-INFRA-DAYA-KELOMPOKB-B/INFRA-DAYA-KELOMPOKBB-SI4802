<?php

namespace App\Observers;

use App\Models\DisposisiPenugasan;
use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Support\Facades\Schema;

class DisposisiPenugasanObserver
{
    /**
     * FR22-03 / PBI-28: Buat notifikasi untuk Petugas Lapangan saat disposisi baru diterbitkan.
     */
    public function created(DisposisiPenugasan $disposisi): void
    {
        if (! Schema::hasColumn('notifikasi', 'tipe')) {
            app(NotifikasiService::class)->notifyDisposisiCreated($disposisi);

            return;
        }

        if (! $disposisi->petugas_id) {
            return;
        }

        $disposisi->loadMissing('laporan');
        $nomorTiket = $disposisi->laporan?->nomor_tiket ?? "#{$disposisi->laporan_id}";

        Notifikasi::create([
            'user_id' => $disposisi->petugas_id,
            'tipe' => Notifikasi::TIPE_DISPOSISI_BARU,
            'judul' => 'Penugasan Baru',
            'pesan' => "Anda mendapat penugasan baru ({$disposisi->nomor_surat_tugas}) untuk laporan {$nomorTiket}.",
            'tautan' => route('petugas.tugas.show', $disposisi->id, false),
            'status' => Notifikasi::STATUS_BELUM_DIBACA,
        ]);
    }
}

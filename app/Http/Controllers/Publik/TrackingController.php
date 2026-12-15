<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\LaporanKerusakan;
use App\Services\TimelineService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(
        protected TimelineService $timelineService,
    ) {}

    /**
     * Halaman publik untuk melacak status laporan berdasarkan nomor tiket (PBI-27).
     */
    public function index(Request $request, ?string $nomor_tiket = null): View
    {
        $hasSubmittedSearch = $nomor_tiket !== null || $request->query->has('nomor_tiket');
        $nomorTiket = trim($nomor_tiket ?? (string) $request->query('nomor_tiket', ''));
        $laporan = null;
        $timeline = null;
        $searched = false;
        $validationError = null;

        // AC06-05: Tolak input kosong atau hanya berisi spasi sebelum menjalankan query pencarian
        if ($hasSubmittedSearch && $nomorTiket === '') {
            $validationError = 'Kode unik / nomor tiket wajib diisi.';
        } elseif ($nomorTiket !== '') {
            $searched = true;

            // AC06-02 & AC06-03: Pencarian exact match case-insensitive dengan parameter binding aman (anti-SQLi)
            // AC06-06: Jangan memuat relasi warga (email/telepon pribadi) pada akses pelacakan publik
            $laporan = LaporanKerusakan::with([
                'kelurahan.kecamatan',
                'kategori',
                'riwayatStatus.user',
                'disposisi.petugas',
                'umpanBalik',
            ])
                ->whereRaw('LOWER(nomor_tiket) = ?', [mb_strtolower($nomorTiket)])
                ->first();

            // [PBI-27 & PBI-25] Bangun linimasa status yang sama untuk halaman pelacakan publik
            if ($laporan) {
                $timeline = $this->timelineService->buildTimeline($laporan);
            }
        }

        return view('publik.tracking', compact('laporan', 'nomorTiket', 'searched', 'timeline', 'validationError'));
    }
}

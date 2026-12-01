<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\LaporanKerusakan;
use App\Services\KategoriService;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanPublikController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService,
        protected KategoriService $kategoriService,
    ) {}

    /**
     * Menampilkan daftar laporan kerusakan infrastruktur untuk partisipasi & upvote warga (PBI-40).
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $kategoriId = $request->query('kategori_id');
        $search = $request->query('search');
        $sort = $request->query('sort');

        $laporanList = $this->laporanService->getPaginatedLaporanPublik(
            $status ?: null,
            $kategoriId && is_numeric($kategoriId) ? (int) $kategoriId : null,
            $search ?: null,
            $sort ?: null,
            auth()->id()
        );

        $kategoriList = $this->kategoriService->getAllKategori();

        return view('publik.laporan.index', compact(
            'laporanList',
            'kategoriList',
            'status',
            'kategoriId',
            'search',
            'sort'
        ));
    }

    /**
     * Menampilkan detail laporan publik beserta jumlah upvote & tombol dukungan warga (PBI-40).
     */
    public function show(int $id): View
    {
        $laporan = LaporanKerusakan::with([
            'kelurahan.kecamatan',
            'kategori',
            'warga',
            'riwayatStatus.user',
            'disposisi.petugas',
            'umpanBalik',
        ])
            ->withCount('upvotes')
            ->when(auth()->check(), function ($query) {
                $query->withExists([
                    'upvotes as user_has_upvoted' => fn ($q) => $q->where('warga_id', auth()->id()),
                ]);
            })
            ->findOrFail($id);

        return view('publik.laporan.show', compact('laporan'));
    }
}

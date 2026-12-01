<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKomentarRequest;
use App\Models\Komentar;
use App\Models\LaporanKerusakan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class KomentarController extends Controller
{
    /**
     * FR23-01 s/d FR23-08: Simpan komentar baru pada tiket laporan.
     */
    public function store(StoreKomentarRequest $request, LaporanKerusakan $laporan): JsonResponse|RedirectResponse
    {
        $komentar = Komentar::create([
            'laporan_id' => $laporan->id,
            'user_id' => $request->user()->id,
            'isi_komentar' => $request->validated('isi_komentar'),
        ]);

        $komentar->load('user');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Komentar berhasil ditambahkan.',
                'komentar' => [
                    'id' => $komentar->id,
                    'user_name' => $komentar->user->name,
                    'role' => $komentar->user->role,
                    'role_label' => $komentar->role_label,
                    'isi_komentar' => $komentar->isi_komentar,
                    'created_at' => $komentar->created_at?->format('d M Y, H:i'),
                ],
            ], 201);
        }

        return back()->with('success', 'Komentar berhasil ditambahkan.');
    }
}

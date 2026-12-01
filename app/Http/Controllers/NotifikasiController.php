<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * FR22-09: Menampilkan halaman pusat notifikasi milik pengguna dengan pencarian judul/pesan.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $notifikasiList = Notifikasi::where('user_id', auth()->id())
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhere('pesan', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $unreadCount = Notifikasi::where('user_id', auth()->id())
            ->belumDibaca()
            ->count();

        return view('notifikasi.index', compact('notifikasiList', 'unreadCount', 'search'));
    }

    /**
     * FR22-05 & FR22-06: Tandai notifikasi sebagai Sudah Dibaca lalu arahkan ke tautan tiket terkait.
     */
    public function baca(Notifikasi $notifikasi): RedirectResponse
    {
        Gate::authorize('update', $notifikasi);

        if ($notifikasi->isBelumDibaca()) {
            $notifikasi->update(['status' => Notifikasi::STATUS_SUDAH_DIBACA]);
        }

        return redirect($notifikasi->tautan ?: route('notifikasi.index'));
    }

    /**
     * FR22-07: Tandai seluruh notifikasi Belum Dibaca milik pengguna saat ini sebagai Sudah Dibaca.
     */
    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        Notifikasi::where('user_id', auth()->id())
            ->belumDibaca()
            ->update(['status' => Notifikasi::STATUS_SUDAH_DIBACA]);

        return back()->with('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
    }
}

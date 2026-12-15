<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
            if (Schema::hasColumn('notifikasi', 'status')) {
                $notifikasi->update(['status' => Notifikasi::STATUS_SUDAH_DIBACA]);
            } else {
                $notifikasi->markAsRead();
            }
        }

        $target = $notifikasi->tautan;
        if (! $target && $notifikasi->laporan_id) {
            $user = auth()->user();
            if ($user?->isAdmin()) {
                $target = route('admin.verifikasi.show', $notifikasi->laporan_id, false);
            } elseif ($user?->isWarga()) {
                $target = route('warga.laporan.show', $notifikasi->laporan_id, false);
            }
        }

        return redirect($target ?: route('notifikasi.index'));
    }

    /**
     * FR22-07: Tandai seluruh notifikasi Belum Dibaca milik pengguna saat ini sebagai Sudah Dibaca.
     */
    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        $query = Notifikasi::where('user_id', auth()->id())->belumDibaca();

        if (Schema::hasColumn('notifikasi', 'status')) {
            $query->update(['status' => Notifikasi::STATUS_SUDAH_DIBACA]);
        } else {
            $query->update(['read_at' => now()]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
    }
}

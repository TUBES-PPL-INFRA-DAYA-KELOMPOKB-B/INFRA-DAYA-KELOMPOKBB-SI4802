<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function __construct(
        protected NotifikasiService $notifikasiService,
    ) {}

    /**
     * Menampilkan halaman Kotak Notifikasi Status Laporan warga (PBI-28).
     */
    public function index(): View
    {
        $userId = (int) auth()->id();
        $notifikasiList = $this->notifikasiService->getNotificationsForUser($userId, 15);
        $unreadCount = $this->notifikasiService->getUnreadCount($userId);

        return view('warga.notifikasi.index', compact('notifikasiList', 'unreadCount'));
    }

    /**
     * Menandai satu notifikasi telah dibaca (read_at) dan mengarahkan ke detail laporan terkait.
     */
    public function read(Notifikasi $notifikasi): RedirectResponse
    {
        Gate::authorize('update', $notifikasi);

        $this->notifikasiService->markAsRead($notifikasi);

        return redirect()->route('warga.laporan.show', $notifikasi->laporan_id);
    }

    /**
     * Menandai seluruh notifikasi milik warga yang sedang login sebagai telah dibaca.
     */
    public function markAllRead(): RedirectResponse
    {
        $this->notifikasiService->markAllAsRead((int) auth()->id());

        return redirect()
            ->route('warga.notifikasi.index')
            ->with('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }
}


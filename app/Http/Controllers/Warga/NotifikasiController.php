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

   
    public function index(): View
    {
        $userId = (int) auth()->id(); 
        $notifikasiList = $this->notifikasiService->getNotificationsForUser($userId, 15); // Ambil 15 notif terbaru
        $unreadCount = $this->notifikasiService->getUnreadCount($userId); 

        return view('warga.notifikasi.index', compact('notifikasiList', 'unreadCount'));
    }

     
    public function read(Notifikasi $notifikasi): RedirectResponse
    {
        Gate::authorize('update', $notifikasi); 

        $this->notifikasiService->markAsRead($notifikasi); 

        return redirect()->route('warga.laporan.show', $notifikasi->laporan_id); 
    }

    
    public function markAllRead(): RedirectResponse
    {
        $this->notifikasiService->markAllAsRead((int) auth()->id());

        return redirect()
            ->route('warga.notifikasi.index')
            ->with('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }
}


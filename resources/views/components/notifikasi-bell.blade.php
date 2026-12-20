@props(['variant' => 'light'])

@php
    $user = auth()->user();
    $unreadCount = $user ? \App\Models\Notifikasi::where('user_id', $user->id)->belumDibaca()->count() : 0;
    $recentNotifications = $user
        ? \App\Models\Notifikasi::where('user_id', $user->id)->orderByDesc('created_at')->take(8)->get()
        : collect();

    $isDark = $variant === 'dark';
    $btnClass = $isDark
        ? 'inline-flex items-center gap-1 p-2 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition-colors'
        : 'inline-flex items-center gap-1 p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors';
@endphp

@if($user)
<div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
    <button
        type="button"
        @click="notifOpen = !notifOpen"
        dusk="notifikasi-bell-btn"
        aria-label="Notifikasi"
        aria-haspopup="true"
        :aria-expanded="notifOpen.toString()"
        class="{{ $btnClass }}"
        style="display: inline-flex; align-items: center; gap: 0.25rem;"
    >
        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if($unreadCount > 0)
            <span
                dusk="notifikasi-badge"
                class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-bold leading-none shadow-sm"
                style="display: inline-flex; align-items: center; justify-content: center; background-color: #e11d48; color: #ffffff;"
            >
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="notifOpen"
        x-transition
        style="display: none;"
        dusk="notifikasi-panel"
        class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-slate-200 shadow-2xl text-slate-800 z-50 overflow-hidden"
    >
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Notifikasi</h3>
                <p class="text-[11px] text-slate-500">{{ $unreadCount }} belum dibaca</p>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifikasi.tandai-semua', [], false) }}">
                    @csrf
                    <button
                        type="submit"
                        dusk="notifikasi-tandai-semua-btn"
                        class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 hover:underline cursor-pointer"
                    >
                        Tandai Semua Sebagai Dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            @forelse($recentNotifications as $notif)
                <a
                    href="{{ route('notifikasi.baca', $notif->id, false) }}"
                    dusk="notifikasi-item-{{ $notif->id }}"
                    class="block px-4 py-3 hover:bg-slate-50 transition-colors {{ $notif->isBelumDibaca() ? 'bg-blue-50/50' : '' }}"
                >
                    <div class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-2 w-2 rounded-full shrink-0 {{ $notif->isBelumDibaca() ? 'bg-blue-600' : 'bg-slate-300' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $notif->judul }}</p>
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded {{ $notif->isBelumDibaca() ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500' }} shrink-0">
                                    {{ $notif->status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-0.5 line-clamp-2">{{ $notif->pesan }}</p>
                            <p class="text-[10px] text-slate-400 mt-1">{{ $notif->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>
                </a>
            @empty
                <div class="px-4 py-8 text-center text-xs text-slate-400">
                    Belum ada notifikasi untuk Anda.
                </div>
            @endforelse
        </div>

        <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50 text-center">
            <a href="{{ route('notifikasi.index', [], false) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                Lihat Semua Notifikasi &rarr;
            </a>
        </div>
    </div>
</div>
@endif

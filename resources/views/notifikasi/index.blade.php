@php
    $isWarga = auth()->user()?->isWarga();
    $layoutComponent = $isWarga ? 'warga-layout' : 'admin-layout';
@endphp

<x-dynamic-component :component="$layoutComponent" title="Pusat Notifikasi">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pusat Notifikasi</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Anda memiliki <span class="font-bold text-slate-800">{{ $unreadCount }}</span> notifikasi belum dibaca.
                </p>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifikasi.tandai-semua', [], false) }}">
                    @csrf
                    <button
                        type="submit"
                        dusk="notifikasi-page-tandai-semua-btn"
                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 text-xs font-bold shadow-xs transition-colors cursor-pointer"
                    >
                        Tandai Semua Sebagai Dibaca
                    </button>
                </form>
            @endif
        </div>

        <x-card class="p-4 sm:p-6 space-y-4">
            <form method="GET" action="{{ route('notifikasi.index', [], false) }}" class="flex flex-col sm:flex-row gap-2.5">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari berdasarkan judul atau isi pesan..."
                    class="flex-1 rounded-xl border border-slate-300 px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                >
                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 text-xs font-bold cursor-pointer">
                        Cari
                    </button>
                    @if($search !== '')
                        <a href="{{ route('notifikasi.index', [], false) }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="divide-y divide-slate-100">
                @forelse($notifikasiList as $notif)
                    <a
                        href="{{ route('notifikasi.baca', $notif->id, false) }}"
                        class="block py-3.5 px-3 rounded-xl hover:bg-slate-50 transition-colors {{ $notif->isBelumDibaca() ? 'bg-blue-50/40' : '' }}"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="mt-1.5 h-2.5 w-2.5 rounded-full shrink-0 {{ $notif->isBelumDibaca() ? 'bg-blue-600' : 'bg-slate-300' }}"></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-800">{{ $notif->judul }}</p>
                                    <p class="text-xs text-slate-600 mt-1">{{ $notif->pesan }}</p>
                                    <p class="text-[11px] text-slate-400 mt-1.5">{{ $notif->created_at?->format('d M Y, H:i') }} ({{ $notif->created_at?->diffForHumans() }})</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full shrink-0 {{ $notif->isBelumDibaca() ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $notif->status }}
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="py-12 text-center text-sm text-slate-400">
                        Tidak ada notifikasi yang ditemukan.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $notifikasiList->links() }}
            </div>
        </x-card>
    </div>
</x-dynamic-component>

<x-warga-layout title="Notifikasi Status Laporan">
    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-bold text-[#1F3A5F] tracking-tight">Notifikasi status laporan</h1>
                <p class="text-sm text-slate-500 mt-1">Pantau setiap pembaruan status penanganan laporan kerusakan yang Anda ajukan secara transparan.</p>
            </div>
            <div>
                <a href="{{ route('warga.laporan.saya') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm transition-all shadow-xs">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Lihat Laporan Saya
                </a>
            </div>
        </div>

        <!-- Main Grid: Kotak Notifikasi (Left 2/3) + Pengaturan (Right 1/3) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Kotak Notifikasi -->
            <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" dusk="kotak-notifikasi">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div class="flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-xl bg-[#1F3A5F]/10 text-[#1F3A5F] flex items-center justify-center">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        </span>
                        <h2 class="text-base font-bold text-[#1F3A5F]">Kotak notifikasi</h2>
                    </div>
                    <span class="text-xs font-medium text-slate-500">Terbaru di atas</span>
                </div>

                @if ($notifikasiList->isEmpty())
                    <!-- Empty State -->
                    <div class="px-6 py-14 text-center" dusk="empty-notifikasi">
                        <div class="mx-auto h-14 w-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-4">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Belum ada notifikasi</h3>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mt-1.5">
                            Anda belum memiliki pemberitahuan pembaruan status laporan saat ini. Setiap perubahan status laporan Anda akan muncul otomatis di sini.
                        </p>
                        <div class="mt-6">
                            <a href="{{ route('warga.laporan.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1F3A5F] hover:bg-[#172c48] text-white text-sm font-semibold transition-all shadow-xs">
                                Buat Laporan Baru
                            </a>
                        </div>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($notifikasiList as $notif)
                            @php
                                $isUnread = ! $notif->isRead();
                            @endphp
                            <form method="POST" action="{{ route('warga.notifikasi.read', $notif->id) }}" class="block">
                                @csrf
                                <button
                                    type="submit"
                                    dusk="notif-item-{{ $notif->id }}"
                                    class="w-full text-left px-6 py-4 transition-colors flex items-start gap-4 {{ $isUnread ? 'bg-blue-50/60 hover:bg-blue-50' : 'bg-white hover:bg-slate-50' }}"
                                >
                                    <!-- Status Dot / Icon -->
                                    <div class="mt-1 flex-shrink-0">
                                        @if ($isUnread)
                                            <span class="inline-flex h-3 w-3 rounded-full bg-blue-600 ring-4 ring-blue-100" title="Belum dibaca"></span>
                                        @else
                                            <span class="inline-flex h-3 w-3 rounded-full bg-slate-300" title="Sudah dibaca"></span>
                                        @endif
                                    </div>

                                    <!-- Content -->
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-sm font-bold {{ $isUnread ? 'text-[#1F3A5F]' : 'text-slate-700' }}">
                                                    {{ $notif->judul }}
                                                </span>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                    {{ $notif->nomor_tiket }}
                                                </span>
                                            </div>

                                            @if ($isUnread)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    Belum dibaca
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">
                                                    Sudah dibaca
                                                </span>
                                            @endif
                                        </div>

                                        <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                                            {{ $notif->pesan }}
                                        </p>

                                        <div class="mt-2 flex items-center gap-3 text-xs text-slate-400">
                                            <span title="{{ $notif->created_at?->format('Y-m-d H:i:s') }}">
                                                {{ $notif->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                            </span>
                                            <span>&bull;</span>
                                            <span>{{ $notif->created_at?->diffForHumans() }}</span>
                                        </div>
                                    </div>

                                    <!-- Chevron -->
                                    <div class="self-center text-slate-300 flex-shrink-0">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </div>
                                </button>
                            </form>
                        @endforeach
                    </div>

                    @if ($notifikasiList->hasPages())
                        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                            {{ $notifikasiList->links() }}
                        </div>
                    @endif
                @endif
            </section>

            <!-- Panel Pengaturan (Sisi Kanan) -->
            <aside class="lg:col-span-1 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-5" dusk="panel-pengaturan">
                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                    <span class="h-8 w-8 rounded-xl bg-[#0E7C86]/10 text-[#0E7C86] flex items-center justify-center">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <h2 class="text-base font-bold text-[#1F3A5F]">Pengaturan</h2>
                </div>

                <!-- Unread Counter -->
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-4">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Notifikasi</div>
                    <div class="mt-1.5 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold text-[#1F3A5F]" dusk="unread-count">{{ $unreadCount }}</span>
                        <span class="text-sm font-semibold text-slate-600">belum dibaca</span>
                    </div>
                </div>

                <!-- Mark All Read Button -->
                <form method="POST" action="{{ route('warga.notifikasi.read-all') }}">
                    @csrf
                    <button
                        type="submit"
                        dusk="btn-mark-all-read"
                        @disabled($unreadCount === 0)
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm transition-all shadow-xs {{ $unreadCount > 0 ? 'bg-[#1F3A5F] hover:bg-[#172c48] text-white cursor-pointer' : 'bg-slate-100 text-slate-400 cursor-not-allowed' }}"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Tandai semua dibaca</span>
                    </button>
                </form>

                <p class="text-xs text-slate-500 leading-relaxed">
                    Klik salah satu item pada <strong>Kotak notifikasi</strong> untuk menandainya sebagai telah dibaca sekaligus membuka detail laporan terkait.
                </p>
            </aside>
        </div>
    </div>
</x-warga-layout>


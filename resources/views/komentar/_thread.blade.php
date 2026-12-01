@php
    $isCancelled = $laporan->status === 'dibatalkan';
    $komentarList = $laporan->komentarLaporan;
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start" dusk="komentar-section">
    <!-- Kartu Utama: Percakapan Laporan -->
    <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" dusk="percakapan-laporan">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <div class="flex items-center gap-2.5">
                <span class="h-8 w-8 rounded-xl bg-[#1F3A5F]/10 text-[#1F3A5F] flex items-center justify-center">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                </span>
                <h2 class="text-base font-bold text-[#1F3A5F]">Percakapan laporan</h2>
            </div>
            <span class="text-xs font-medium text-slate-500">{{ $komentarList->count() }} komentar</span>
        </div>

        <!-- Daftar Riwayat Komentar (Kronologis Terlama -> Terbaru) -->
        <div class="p-6 space-y-4">
            @forelse ($komentarList as $komentar)
                @php
                    $role = $komentar->user?->role;
                    $roleBadgeClass = match ($role) {
                        'admin' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'petugas' => 'bg-teal-50 text-[#0E7C86] border-teal-200',
                        default => 'bg-amber-50 text-amber-800 border-amber-200',
                    };
                @endphp
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4 space-y-2" dusk="komentar-item-{{ $komentar->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-bold text-slate-800">{{ $komentar->user?->name ?? 'Pengguna' }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $roleBadgeClass }}">
                                {{ $komentar->role_label }}
                            </span>
                        </div>
                        <span class="text-[11px] text-slate-400" title="{{ $komentar->created_at?->format('Y-m-d H:i:s') }}">
                            {{ $komentar->created_at?->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                    </div>
                    <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $komentar->isi_komentar }}</p>
                </div>
            @empty
                <div class="py-8 text-center rounded-xl border border-dashed border-slate-200 bg-slate-50/40" dusk="empty-komentar">
                    <p class="text-sm font-semibold text-slate-600">Belum ada percakapan pada tiket ini.</p>
                    <p class="text-xs text-slate-400 mt-1">Gunakan formulir di bawah untuk berdiskusi atau menanyakan tindak lanjut laporan.</p>
                </div>
            @endforelse
        </div>

        <!-- Formulir Pengiriman Komentar / Pemberitahuan Ditutup -->
        <div class="px-6 py-5 border-t border-slate-100 bg-slate-50/40">
            @if ($isCancelled)
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 flex items-start gap-3" dusk="komentar-closed-notice">
                    <svg class="h-5 w-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <div>
                        <h3 class="text-xs font-bold tracking-wider text-rose-800">Kolom komentar telah ditutup</h3>
                        <p class="text-sm text-rose-700 mt-0.5">
                            Laporan ini berstatus <strong>Dibatalkan</strong>. Pengiriman komentar baru dinonaktifkan, namun riwayat percakapan sebelumnya tetap dapat dibaca.
                        </p>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('laporan.komentar.store', $laporan->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="isi_komentar" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tulis komentar <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="isi_komentar"
                            name="isi_komentar"
                            rows="3"
                            dusk="input-komentar"
                            placeholder="Tambahkan informasi yang relevan..."
                            class="w-full rounded-xl border-slate-300 focus:border-[#0E7C86] focus:ring-2 focus:ring-[#0E7C86]/30 text-sm text-slate-800"
                        >{{ old('isi_komentar') }}</textarea>
                        @error('isi_komentar')
                            <p class="text-xs text-rose-600 mt-1 font-semibold" dusk="error-komentar">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            dusk="btn-kirim-komentar"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1F3A5F] hover:bg-[#172c48] text-white text-sm font-bold shadow-xs transition-all cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span>Kirim komentar</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </section>

    <!-- Panel Samping: Ketentuan Diskusi -->
    <aside class="lg:col-span-1 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-4" dusk="ketentuan-diskusi">
        <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
            <span class="h-8 w-8 rounded-xl bg-[#0E7C86]/10 text-[#0E7C86] flex items-center justify-center">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <h2 class="text-base font-bold text-[#1F3A5F]">Ketentuan diskusi</h2>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nomor Tiket Aktif</div>
            <div class="mt-1 font-mono text-sm font-bold text-[#0E7C86]" dusk="ketentuan-nomor-tiket">
                {{ $laporan->nomor_tiket }}
            </div>
        </div>

        <ul class="space-y-2.5 text-xs text-slate-600 leading-relaxed">
            <li class="flex items-start gap-2">
                <span class="mt-1 h-1.5 w-1.5 rounded-full bg-[#0E7C86] flex-shrink-0"></span>
                <span>Diskusi hanya dapat diakses oleh <strong>Warga Pelapor</strong> pemilik tiket, <strong>Admin DSDABM</strong>, dan <strong>Petugas Lapangan</strong> yang ditugaskan.</span>
            </li>
            <li class="flex items-start gap-2">
                <span class="mt-1 h-1.5 w-1.5 rounded-full bg-amber-500 flex-shrink-0"></span>
                <span>Apabila tiket dibatalkan, kolom komentar akan ditutup secara otomatis dan seluruh riwayat percakapan tetap dapat dibaca.</span>
            </li>
        </ul>
    </aside>
</div>


@props([
    'laporan',
    'compact' => false,
])

@if (\Illuminate\Support\Facades\Route::has('laporan.upvote.store') && method_exists($laporan, 'upvotes'))
@php
    $user = auth()->user();
    $upvotesCount = $laporan->upvotes_count ?? $laporan->upvotes()->count();
    $isUpvoted = $laporan->isUpvotedBy($user);
    $allowCancel = (bool) config('infradaya.upvote.allow_cancel', true);
    $allowSelfUpvote = (bool) config('infradaya.upvote.allow_self_upvote', false);
    $isOwner = $user && (int) $laporan->warga_id === (int) $user->id;
    $canReceiveStatus = $laporan->canReceiveUpvote();
@endphp

<div
    class="upvote-widget {{ $compact ? '' : 'w-full' }}"
    data-laporan-id="{{ $laporan->id }}"
    data-upvote-url="{{ route('laporan.upvote.store', $laporan->id) }}"
    data-cancel-url="{{ route('laporan.upvote.destroy', $laporan->id) }}"
    data-authenticated="{{ $user ? 'true' : 'false' }}"
    data-is-warga="{{ $user && $user->isWarga() ? 'true' : 'false' }}"
    data-login-url="{{ route('login') }}"
>
    <div class="flex flex-wrap items-center gap-2">
        <!-- Badge Jumlah Dukungan -->
        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200 text-xs font-bold text-[#1F3A5F]">
            <svg class="h-4 w-4 text-[#0E7C86]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/>
            </svg>
            <span data-upvote-count dusk="upvote-count-{{ $laporan->id }}">{{ $upvotesCount }}</span>
            <span class="font-medium text-slate-500">Dukungan</span>
        </div>

        @if (! $canReceiveStatus)
            <!-- Status Laporan Tidak Menerima Upvote Baru -->
            <span
                dusk="upvote-closed-notice-{{ $laporan->id }}"
                title="Upvote ditutup untuk laporan yang sudah selesai atau ditolak"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-semibold text-slate-500"
            >
                Upvote Ditutup
            </span>
        @elseif (! $user)
            <!-- Tamu / Belum Login: Tombol tetap terlihat, klik memicu prompt login -->
            <button
                type="button"
                data-upvote-btn
                dusk="btn-upvote-{{ $laporan->id }}"
                aria-pressed="false"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-[#1F3A5F] hover:bg-teal-50 hover:border-[#0E7C86] hover:text-[#0E7C86] text-xs font-bold shadow-xs transition cursor-pointer"
            >
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/>
                </svg>
                <span data-upvote-label>Upvote</span>
            </button>
        @elseif (! $user->isWarga())
            <!-- Role Non-Warga (Admin / Petugas / Pimpinan) hanya dapat melihat jumlah upvote -->
            <span class="inline-flex items-center px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-semibold text-slate-500">
                Khusus Warga
            </span>
        @elseif (! $allowSelfUpvote && $isOwner)
            <!-- Pelapor Sendiri (jika self-upvote dinonaktifkan oleh kebijakan) -->
            <span
                dusk="upvote-self-notice-{{ $laporan->id }}"
                title="Pelapor tidak dapat memberikan upvote pada laporan miliknya sendiri"
                class="inline-flex items-center px-2.5 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-semibold text-amber-800"
            >
                Laporan Anda
            </span>
        @else
            <!-- Warga Terautentikasi & Memenuhi Syarat -->
            <button
                type="button"
                data-upvote-btn
                dusk="btn-upvote-{{ $laporan->id }}"
                aria-pressed="{{ $isUpvoted ? 'true' : 'false' }}"
                {{ $isUpvoted ? 'disabled' : '' }}
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border text-xs font-bold shadow-xs transition {{ $isUpvoted ? 'bg-[#0E7C86] text-white border-[#0E7C86] cursor-default' : 'bg-white text-[#1F3A5F] border-slate-300 hover:bg-teal-50 hover:border-[#0E7C86] hover:text-[#0E7C86] cursor-pointer' }}"
            >
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/>
                </svg>
                <span data-upvote-label>{{ $isUpvoted ? 'Sudah Di-upvote' : 'Upvote' }}</span>
            </button>

            @if ($allowCancel)
                <button
                    type="button"
                    data-cancel-upvote-btn
                    dusk="btn-cancel-upvote-{{ $laporan->id }}"
                    class="{{ $isUpvoted ? '' : 'hidden' }} inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer"
                >
                    <span>Batalkan</span>
                </button>
            @endif
        @endif
    </div>

    <!-- Container Feedback Sukses / Error AJAX -->
    <div
        data-upvote-feedback
        dusk="upvote-feedback-{{ $laporan->id }}"
        role="status"
        aria-live="polite"
        class="hidden mt-2 text-xs font-medium rounded-xl px-3 py-2"
    ></div>
</div>
@endif

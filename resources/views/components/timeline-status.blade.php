@props([
    'laporan',
    'timeline' => null,
])

@php
    $timelineData = $timeline ?? app(\App\Services\TimelineService::class)->buildTimeline($laporan);
    $steps = $timelineData['steps'] ?? [];
    $proof = $timelineData['proof'] ?? [];
    $modalId = 'timeline-proof-modal-' . $laporan->id;
@endphp

<x-card class="p-6 space-y-5" dusk="timeline-status-card">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E7C86]">PBI-25 &bull; Tracking Timeline</span>
            <h2 class="text-base font-bold text-[#1F3A5F]">Linimasa Status Penanganan</h2>
        </div>
        <x-badge-status :status="$laporan->status" />
    </div>

    <div class="relative space-y-0">
        @foreach($steps as $step)
            @php
                $state = $step['state'];
                $isLast = $loop->last;

                $circleClasses = match($state) {
                    'completed' => 'bg-emerald-600 text-white border-emerald-600 ring-4 ring-emerald-50',
                    'active' => 'bg-[#0E7C86] text-white border-[#0E7C86] ring-4 ring-teal-50',
                    'rejected' => 'bg-rose-600 text-white border-rose-600 ring-4 ring-rose-50',
                    'skipped' => 'bg-slate-200 text-slate-500 border-slate-300',
                    default => 'bg-slate-100 text-slate-400 border-slate-300',
                };

                $lineClasses = match($state) {
                    'completed' => 'bg-emerald-300',
                    'active' => 'bg-teal-200',
                    'rejected' => 'bg-rose-200',
                    default => 'bg-slate-200',
                };

                $badgeClasses = match($state) {
                    'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'active' => 'bg-teal-50 text-[#0E7C86] border-teal-200',
                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'skipped' => 'bg-slate-100 text-slate-500 border-slate-200',
                    default => 'bg-slate-100 text-slate-500 border-slate-200',
                };

                $badgeLabel = match($state) {
                    'completed' => 'Selesai',
                    'active' => 'Aktif',
                    'rejected' => 'Ditolak',
                    'skipped' => 'Tidak Dilalui',
                    default => 'Menunggu',
                };

                $titleClasses = match($state) {
                    'completed' => 'text-slate-900',
                    'active' => 'text-[#1F3A5F]',
                    'rejected' => 'text-rose-700',
                    default => 'text-slate-400',
                };
            @endphp

            <div
                class="flex gap-4 {{ $isLast ? '' : 'pb-6' }} relative"
                dusk="timeline-step-{{ $step['number'] }}"
                data-state="{{ $state }}"
            >
                {{-- Indikator Nomor / Ikon & Garis Penghubung --}}
                <div class="flex flex-col items-center">
                    <div class="h-9 w-9 rounded-full border-2 flex items-center justify-center text-xs font-extrabold flex-shrink-0 transition {{ $circleClasses }}">
                        @if($state === 'completed')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                        @elseif($state === 'rejected')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        @elseif($state === 'skipped')
                            <span>&mdash;</span>
                        @else
                            <span>{{ $step['number'] }}</span>
                        @endif
                    </div>

                    @if(!$isLast)
                        <div class="w-0.5 flex-1 mt-1.5 {{ $lineClasses }}"></div>
                    @endif
                </div>

                {{-- Konten Tahap --}}
                <div class="flex-1 pt-0.5 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-bold {{ $titleClasses }}">
                                {{ $step['title'] }}
                            </h3>
                            <span
                                dusk="timeline-step-{{ $step['number'] }}-state"
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClasses }}"
                            >
                                {{ $badgeLabel }}
                            </span>
                        </div>

                        @if($step['timestamp'])
                            <span
                                dusk="timeline-step-{{ $step['number'] }}-time"
                                class="text-xs font-medium {{ $state === 'rejected' ? 'text-rose-600' : 'text-slate-500' }}"
                            >
                                {{ $step['timestamp'] }}
                            </span>
                        @else
                            <span
                                dusk="timeline-step-{{ $step['number'] }}-time"
                                class="text-xs text-slate-400 italic"
                            >
                                {{ in_array($state, ['pending', 'skipped'], true) ? 'Belum tercapai' : 'Waktu belum tercatat' }}
                            </span>
                        @endif
                    </div>

                    <p class="text-xs mt-1 leading-relaxed {{ in_array($state, ['pending', 'skipped'], true) ? 'text-slate-400' : 'text-slate-600' }}">
                        {{ $step['description'] }}
                    </p>

                    {{-- Detail Tambahan Tahap 2: Disposisi Penugasan --}}
                    @if($step['key'] === 'processed' && in_array($state, ['active', 'completed'], true))
                        @if(!empty($step['meta']['petugas_name']) || !empty($step['meta']['catatan_instruksi']))
                            <div class="mt-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                                @if(!empty($step['meta']['nomor_surat_tugas']))
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-500">Nomor Surat Tugas</span>
                                        <span class="font-mono font-bold text-[#1F3A5F]">{{ $step['meta']['nomor_surat_tugas'] }}</span>
                                    </div>
                                @endif
                                @if(!empty($step['meta']['petugas_name']))
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-500">Petugas Ditugaskan</span>
                                        <span class="font-bold text-slate-800">{{ $step['meta']['petugas_name'] }}</span>
                                    </div>
                                @endif
                                @if(!empty($step['meta']['catatan_instruksi']))
                                    <div class="pt-1 border-t border-slate-200/80">
                                        <span class="text-slate-500 block mb-0.5">Instruksi Admin:</span>
                                        <p class="text-slate-700 font-medium">{{ $step['meta']['catatan_instruksi'] }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif

                    {{-- Detail Tambahan Tahap 3: Ditolak --}}
                    @if($step['key'] === 'rejected' && $state === 'rejected')
                        <div
                            dusk="timeline-rejection-reason"
                            class="mt-2.5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1"
                        >
                            <span class="font-bold uppercase tracking-wider text-[10px] text-rose-700 block">Alasan Penolakan Admin</span>
                            <p class="text-sm font-medium text-rose-900">{{ $step['meta']['alasan_penolakan'] }}</p>
                        </div>
                    @endif

                    {{-- Detail Tambahan Tahap 3: Selesai Diperbaiki + Modal Bukti Penyelesaian --}}
                    @if($step['key'] === 'completed' && $state === 'completed')
                        <div class="mt-2.5 p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2.5 text-xs">
                            <div>
                                <span class="font-bold text-emerald-800 block mb-0.5">Catatan Penyelesaian Petugas:</span>
                                <p class="text-slate-700" dusk="timeline-completion-note">
                                    {{ $step['meta']['catatan_perbaikan'] ?: 'Belum ada catatan penyelesaian dari petugas.' }}
                                </p>
                            </div>

                            @if(!empty($step['meta']['foto_bukti_sesudah']))
                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                    <img
                                        src="{{ asset('storage/' . $step['meta']['foto_bukti_sesudah']) }}"
                                        alt="Thumbnail Bukti Perbaikan {{ $laporan->nomor_tiket }}"
                                        class="h-14 w-20 object-cover rounded-lg border border-emerald-200 bg-white"
                                        dusk="timeline-proof-thumbnail"
                                    >
                                    <button
                                        type="button"
                                        onclick="openProofModal('{{ $modalId }}')"
                                        dusk="btn-lihat-bukti-penyelesaian"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Lihat Bukti Penyelesaian</span>
                                    </button>
                                </div>
                            @else
                                <div class="flex items-center justify-between gap-2 pt-1">
                                    <span class="text-slate-500 italic">Foto bukti perbaikan belum tersedia.</span>
                                    <button
                                        type="button"
                                        onclick="openProofModal('{{ $modalId }}')"
                                        dusk="btn-lihat-bukti-penyelesaian"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer"
                                    >
                                        <span>Detail Penyelesaian</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-card>

@if(!empty($proof['available']))
    {{-- Modal Bukti Penyelesaian pada Linimasa (PBI-25) --}}
    <div
        id="{{ $modalId }}"
        dusk="modal-bukti-penyelesaian"
        class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto"
        onclick="if (event.target === this) closeProofModal('{{ $modalId }}')"
    >
        <div class="bg-white rounded-2xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Bukti Penyelesaian Pekerjaan</span>
                    <h3 class="text-lg font-bold text-[#1F3A5F]">{{ $laporan->nomor_tiket }} &bull; {{ $laporan->judul }}</h3>
                </div>
                <button
                    type="button"
                    onclick="closeProofModal('{{ $modalId }}')"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                    aria-label="Tutup Modal"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex items-center justify-center max-h-64">
                @if(!empty($proof['foto_bukti_sesudah']))
                    <img
                        src="{{ asset('storage/' . $proof['foto_bukti_sesudah']) }}"
                        alt="Foto Bukti Penyelesaian {{ $laporan->nomor_tiket }}"
                        class="w-full h-auto max-h-64 object-contain"
                        dusk="modal-proof-image"
                    >
                @else
                    <div class="py-12 px-4 text-center text-xs text-slate-500">
                        Foto bukti perbaikan belum tersedia.
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-400 block mb-0.5">Waktu Selesai</span>
                    <span class="font-bold text-slate-800">{{ $proof['timestamp'] ?: 'Belum tercatat' }}</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-400 block mb-0.5">Petugas Pelaksana</span>
                    <span class="font-bold text-slate-800">{{ $proof['petugas_name'] ?: '-' }}</span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1">
                <span class="font-bold text-emerald-800 block">Catatan Petugas Lapangan</span>
                <p class="text-slate-700 whitespace-pre-line">{{ $proof['catatan_perbaikan'] ?: 'Belum ada catatan penyelesaian dari petugas.' }}</p>
            </div>

            <div class="flex justify-end gap-2 pt-1">
                @if(!empty($proof['foto_bukti_sesudah']))
                    <a
                        href="{{ asset('storage/' . $proof['foto_bukti_sesudah']) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition"
                    >
                        Buka Ukuran Penuh
                    </a>
                @endif
                <button
                    type="button"
                    onclick="closeProofModal('{{ $modalId }}')"
                    dusk="btn-tutup-modal-bukti"
                    class="px-4 py-2 rounded-xl bg-[#1F3A5F] hover:bg-[#162a45] text-white text-xs font-bold transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        function openProofModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }
        function closeProofModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }
    </script>
@endif

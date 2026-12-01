@php
    $user = auth()->user();
    $isStaff = $user && ($user->isAdmin() || $user->isPetugas());
@endphp

@if ($isStaff)
    <x-admin-layout title="Komentar Laporan {{ $laporan->nomor_tiket }}">
        <div class="max-w-5xl mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-mono text-xs font-bold text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-100">
                            {{ $laporan->nomor_tiket }}
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 capitalize">
                            {{ str_replace('_', ' ', $laporan->status) }}
                        </span>
                    </div>
                    <h1 class="text-2xl font-bold text-[#1F3A5F] tracking-tight">Komentar laporan</h1>
                    <p class="text-sm text-slate-500 mt-1">{{ $laporan->judul }}</p>
                </div>
            </div>

            @include('komentar._thread', ['laporan' => $laporan])
        </div>
    </x-admin-layout>
@else
    <x-warga-layout title="Komentar Laporan {{ $laporan->nomor_tiket }}">
        <div class="max-w-5xl mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-mono text-xs font-bold text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-100">
                            {{ $laporan->nomor_tiket }}
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 capitalize">
                            {{ str_replace('_', ' ', $laporan->status) }}
                        </span>
                    </div>
                    <h1 class="text-2xl font-bold text-[#1F3A5F] tracking-tight">Komentar laporan</h1>
                    <p class="text-sm text-slate-500 mt-1">{{ $laporan->judul }}</p>
                </div>
                <a href="{{ route('warga.laporan.show', $laporan->id) }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-medium transition-colors">
                    Detail Tiket
                </a>
            </div>

            @include('komentar._thread', ['laporan' => $laporan])
        </div>
    </x-warga-layout>
@endif


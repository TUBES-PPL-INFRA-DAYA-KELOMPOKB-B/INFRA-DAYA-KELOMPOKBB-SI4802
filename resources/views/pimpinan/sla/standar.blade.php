<x-admin-layout title="Pengaturan Standar Target Waktu SLA" header="Standar Target Waktu SLA">
    <div class="space-y-6">
        <!-- Header Halaman (PBI-33) -->
        <div class="rounded-2xl bg-white p-5 sm:p-6 shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <span class="rounded-md bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-xs font-bold text-blue-700 tracking-wider">
                        Role: {{ strtoupper(auth()->user()->role) }}
                    </span>
                    <span class="text-xs text-slate-400">&bull;</span>
                    <span class="text-xs font-semibold text-slate-500">
                        {{ $canEdit ? 'Mode Kelola (Admin DSDABM)' : 'Mode Hanya Baca (Pimpinan)' }}
                    </span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    Standar Target Waktu SLA
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Atur batas waktu target respons dan target penyelesaian (jam kalender sejak laporan dibuat) untuk setiap kategori infrastruktur.
                </p>
            </div>

            <a
                href="{{ route('sla.index') }}"
                dusk="kembali-dashboard-sla"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors w-fit"
            >
                <span>&larr; Kembali ke Dashboard SLA</span>
            </a>
        </div>

        <!-- Tabel Pengaturan Target Waktu SLA (KF-33.1 s/d KF-33.5) -->
        <x-card class="p-5 sm:p-6 space-y-4">
            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-700" dusk="standar-validation-errors">
                    <p class="font-bold mb-1">Gagal menyimpan standar target waktu SLA:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($canEdit)
                <form method="POST" action="{{ route('sla.standar.update') }}" novalidate dusk="form-sla-standar">
                    @csrf
                    @method('PUT')
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" dusk="table-sla-standar">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 font-bold">Kategori</th>
                            <th class="py-3 px-4 font-bold">Target Respons (Jam)</th>
                            <th class="py-3 px-4 font-bold">Target Penyelesaian (Jam)</th>
                            <th class="py-3 px-4 font-bold">Terakhir Diubah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($kategoriList as $kat)
                            @php
                                $standar = $kat->slaStandar;
                                $responVal = old("standar.{$kat->id}.target_respon_jam", $standar?->target_respon_jam ?? \App\Models\SlaStandar::DEFAULT_TARGET_RESPON_JAM);
                                $selesaiVal = old("standar.{$kat->id}.target_selesai_jam", $standar?->target_selesai_jam ?? \App\Models\SlaStandar::DEFAULT_TARGET_SELESAI_JAM);
                            @endphp
                            <tr class="hover:bg-slate-50/70" dusk="row-standar-{{ $kat->id }}">
                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-slate-900 block">{{ $kat->nama_kategori }}</span>
                                    <span class="text-[11px] text-slate-400">
                                        Prioritas default: {{ ucfirst($kat->tingkat_keparahan_default ?? 'sedang') }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4">
                                    @if ($canEdit)
                                        <div class="max-w-[160px]">
                                            <input
                                                type="number"
                                                name="standar[{{ $kat->id }}][target_respon_jam]"
                                                id="target_respon_jam_{{ $kat->id }}"
                                                dusk="input-respon-{{ $kat->id }}"
                                                value="{{ $responVal }}"
                                                class="w-full text-xs rounded-xl border-slate-300 focus:ring-2 focus:ring-blue-600 py-2 px-3 font-semibold text-slate-800 @error("standar.{$kat->id}.target_respon_jam") border-rose-400 bg-rose-50 @enderror"
                                            >
                                            <span class="text-[10px] text-slate-400 block mt-1">1 – 720 jam</span>
                                            @error("standar.{$kat->id}.target_respon_jam")
                                                <p class="text-[11px] text-rose-600 font-semibold mt-0.5">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @else
                                        <span class="font-bold text-slate-900">{{ $responVal }} jam</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4">
                                    @if ($canEdit)
                                        <div class="max-w-[160px]">
                                            <input
                                                type="number"
                                                name="standar[{{ $kat->id }}][target_selesai_jam]"
                                                id="target_selesai_jam_{{ $kat->id }}"
                                                dusk="input-selesai-{{ $kat->id }}"
                                                value="{{ $selesaiVal }}"
                                                class="w-full text-xs rounded-xl border-slate-300 focus:ring-2 focus:ring-blue-600 py-2 px-3 font-semibold text-slate-800 @error("standar.{$kat->id}.target_selesai_jam") border-rose-400 bg-rose-50 @enderror"
                                            >
                                            <span class="text-[10px] text-slate-400 block mt-1">1 – 8760 jam (&ge; respons)</span>
                                            @error("standar.{$kat->id}.target_selesai_jam")
                                                <p class="text-[11px] text-rose-600 font-semibold mt-0.5">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @else
                                        <span class="font-bold text-slate-900">{{ $selesaiVal }} jam</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-slate-600">
                                    @if ($standar?->updated_at)
                                        <span class="block font-medium text-slate-800">
                                            {{ $standar->updated_at->format('d/m/Y H:i') }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            Oleh: {{ $standar->updater?->name ?? 'Sistem Default' }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">Belum pernah diubah</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">
                                    Belum ada kategori infrastruktur terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($canEdit)
                    <div class="pt-4 mt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-[11px] text-slate-500">
                            Perubahan target berlaku untuk evaluasi capaian SLA dan deteksi keterlambatan selanjutnya.
                        </p>
                        <button
                            type="submit"
                            dusk="simpan-standar-btn"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors"
                        >
                            <span>Simpan Standar Target</span>
                        </button>
                    </div>
                </form>
            @endif
        </x-card>
    </div>
</x-admin-layout>


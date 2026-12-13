<x-warga-layout title="Penilaian Hasil Perbaikan">
    @php
        $umpanBalik = $laporan->umpanBalik;
        $hasilPerbaikan = $laporan->disposisi?->hasilPerbaikan;
        $fotoSesudah = $hasilPerbaikan?->foto_bukti_sesudah ?? $laporan->foto_bukti_sesudah;
        $catatanPerbaikan = $hasilPerbaikan?->catatan_perbaikan ?? $laporan->catatan_perbaikan;
        $selectedRating = (int) old('rating', 5);
    @endphp

    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="font-mono text-xs font-bold text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-100">
                        {{ $laporan->nomor_tiket }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                        Tuntas Selesai
                    </span>
                </div>
                <h1 class="text-2xl font-bold text-[#1F3A5F] tracking-tight">Penilaian hasil perbaikan</h1>
                <p class="text-sm text-slate-500 mt-1">{{ $laporan->judul }}</p>
            </div>
            <div>
                <a href="{{ route('warga.laporan.show', $laporan->id) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm transition-all shadow-xs">
                    &larr; Detail Tiket
                </a>
            </div>
        </div>

        <!-- Main Grid: Nilai hasil penanganan (Left 2/3) + Bukti penyelesaian (Right 1/3) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Kartu Utama: Nilai hasil penanganan -->
            <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" dusk="card-nilai-penanganan">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div class="flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                            <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        </span>
                        <h2 class="text-base font-bold text-[#1F3A5F]">Nilai hasil penanganan</h2>
                    </div>
                    <span class="font-mono text-xs font-bold text-[#0E7C86]" dusk="penilaian-nomor-tiket">{{ $laporan->nomor_tiket }}</span>
                </div>

                <div class="p-6">
                    @if ($umpanBalik)
                        <!-- Mode Baca (Read-Only setelah 1 kali penilaian) -->
                        <div class="space-y-5" dusk="penilaian-readonly">
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-start gap-3">
                                <svg class="h-5 w-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <div>
                                    <h3 class="text-xs font-bold tracking-wider text-emerald-800">Penilaian telah dikirim (Mode Baca)</h3>
                                    <p class="text-sm text-emerald-700 mt-0.5">
                                        Evaluasi hanya dapat dikirim satu kali per tiket laporan dan tidak dapat diubah kembali.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div>
                                    <span class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Skor Bintang</span>
                                    <div class="flex items-center gap-1.5">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="h-6 w-6 {{ $i <= $umpanBalik->rating ? 'text-amber-400 fill-current' : 'text-slate-300 fill-current' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        @endfor
                                        <span class="ml-2 text-sm font-bold text-slate-800">{{ $umpanBalik->rating }} dari 5 Bintang</span>
                                    </div>
                                </div>

                                <div>
                                    <span class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Ulasan Tertulis</span>
                                    <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $umpanBalik->ulasan_text }}</p>
                                </div>

                                <div class="text-xs text-slate-400 pt-2 border-t border-slate-200/70">
                                    Dikirim pada {{ $umpanBalik->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Formulir Penilaian Aktif (1 kali pengisian) -->
                        <form method="POST" action="{{ route('warga.laporan.penilaian.store', $laporan->id) }}" class="space-y-5" x-data="{ rating: {{ $selectedRating }} }">
                            @csrf

                            <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-3.5 text-xs text-amber-800">
                                <strong>Ketentuan:</strong> Penilaian hasil perbaikan hanya dapat dikirimkan <strong>satu kali</strong> untuk tiket <strong>{{ $laporan->nomor_tiket }}</strong>. Pastikan Anda telah memeriksa foto bukti penyelesaian di panel samping.
                            </div>

                            <!-- Pemilih Rating Bintang Interaktif (1-5) -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">
                                    Rating Bintang (1–5) <span class="text-rose-500">*</span>
                                </label>
                                <div class="flex items-center gap-3">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <label for="penilaian_star_{{ $star }}" dusk="rating-star-{{ $star }}" class="cursor-pointer flex flex-col items-center">
                                            <input
                                                type="radio"
                                                id="penilaian_star_{{ $star }}"
                                                name="rating"
                                                value="{{ $star }}"
                                                x-model.number="rating"
                                                @checked($selectedRating === $star)
                                                class="sr-only"
                                            >
                                            <div
                                                :class="rating >= {{ $star }} ? 'bg-amber-400 border-amber-500 text-slate-950 shadow-sm' : 'bg-white border-slate-200 text-slate-400 hover:border-amber-300'"
                                                class="h-11 w-11 rounded-xl border flex items-center justify-center transition-all"
                                            >
                                                <svg class="h-5 w-5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            </div>
                                            <span class="text-[11px] font-bold text-slate-500 mt-1">{{ $star }} &starf;</span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rating')
                                    <p class="text-xs text-rose-600 mt-1.5 font-semibold" dusk="error-rating">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Kotak Teks Ulasan Tertulis -->
                            <div>
                                <label for="ulasan" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Ulasan tertulis <span class="text-rose-500">*</span>
                                </label>
                                <textarea
                                    id="ulasan"
                                    name="ulasan"
                                    rows="4"
                                    required
                                    dusk="input-ulasan"
                                    placeholder="Tuliskan ulasan Anda mengenai kualitas fisik hasil perbaikan..."
                                    class="w-full rounded-xl border-slate-300 focus:border-[#0E7C86] focus:ring-2 focus:ring-[#0E7C86]/30 text-sm text-slate-800"
                                >{{ old('ulasan') }}</textarea>
                                @error('ulasan')
                                    <p class="text-xs text-rose-600 mt-1 font-semibold" dusk="error-ulasan">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end pt-2">
                                <button
                                    type="submit"
                                    dusk="btn-kirim-penilaian"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1F3A5F] hover:bg-[#172c48] text-white text-sm font-bold shadow-xs transition-all cursor-pointer"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Kirim penilaian</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>

            <!-- Panel Samping: Bukti penyelesaian -->
            <aside class="lg:col-span-1 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-4" dusk="panel-bukti-penyelesaian">
                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                    <span class="h-8 w-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <h2 class="text-base font-bold text-[#1F3A5F]">Bukti penyelesaian</h2>
                </div>

                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Foto Sesudah Diperbaiki</div>
                    <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex items-center justify-center min-h-[160px]">
                        @if ($fotoSesudah)
                            <img src="{{ asset('storage/' . $fotoSesudah) }}" alt="Bukti penyelesaian {{ $laporan->nomor_tiket }}" class="w-full h-48 object-cover" dusk="img-bukti-sesudah">
                        @else
                            <div class="p-6 text-center text-xs text-slate-400">Foto bukti penyelesaian belum tersedia.</div>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-2 text-xs">
                    <div>
                        <span class="text-slate-400 block">Kategori Infrastruktur:</span>
                        <span class="font-bold text-slate-800" dusk="bukti-kategori">{{ $laporan->kategori?->nama_kategori ?? '-' }}</span>
                    </div>
                    @if ($catatanPerbaikan)
                        <div>
                            <span class="text-slate-400 block">Catatan Perbaikan Petugas:</span>
                            <span class="text-slate-700">{{ $catatanPerbaikan }}</span>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </div>
</x-warga-layout>


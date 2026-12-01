<x-warga-layout title="Daftar Laporan Infrastruktur Warga">
    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#0E7C86]/10 text-[#0E7C86]">
                        Partisipasi Warga &bull; PBI-40
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#1F3A5F] tracking-tight">
                    Daftar Laporan Kerusakan Infrastruktur
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Pantau laporan warga Kota Bandung dan berikan dukungan (upvote) untuk aduan infrastruktur yang mendesak ditangani.
                </p>
            </div>
            <div>
                <a href="{{ route('warga.laporan.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#F2A93B] hover:bg-[#d9932b] text-slate-900 font-bold text-sm transition-all shadow-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Buat Laporan Baru
                </a>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <x-card class="p-4 sm:p-5">
            <form method="GET" action="{{ route('laporan.publik.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Laporan</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        dusk="filter-search-laporan"
                        value="{{ $search }}"
                        placeholder="Nomor tiket atau judul kerusakan..."
                        class="w-full text-xs sm:text-sm rounded-xl border-slate-300 focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent py-2 px-3"
                    >
                </div>

                <div>
                    <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                    <select
                        id="status"
                        name="status"
                        dusk="filter-status-laporan"
                        class="w-full text-xs sm:text-sm rounded-xl border-slate-300 focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent py-2 px-3"
                    >
                        <option value="">Semua Status</option>
                        <option value="menunggu_verifikasi" {{ $status === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="diproses" {{ $status === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                        <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <div>
                    <label for="sort" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Urutkan</label>
                    <select
                        id="sort"
                        name="sort"
                        dusk="sort-laporan"
                        class="w-full text-xs sm:text-sm rounded-xl border-slate-300 focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent py-2 px-3"
                    >
                        <option value="terbaru" {{ $sort !== 'terbanyak' ? 'selected' : '' }}>Terbaru</option>
                        <option value="terbanyak" {{ $sort === 'terbanyak' ? 'selected' : '' }}>Dukungan Terbanyak</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        dusk="btn-filter-laporan"
                        class="flex-1 px-4 py-2 rounded-xl bg-[#1F3A5F] hover:bg-[#162a45] text-white text-xs sm:text-sm font-bold transition cursor-pointer"
                    >
                        Terapkan
                    </button>
                    @if ($search || $status || $kategoriId || $sort === 'terbanyak')
                        <a
                            href="{{ route('laporan.publik.index') }}"
                            class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </x-card>

        <!-- Daftar Laporan -->
        @if ($laporanList->isEmpty())
            <x-card class="p-12 text-center">
                <div class="h-16 w-16 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-4">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <h3 class="text-base font-bold text-slate-800">Tidak Ada Laporan Ditemukan</h3>
                <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">Belum ada laporan kerusakan infrastruktur yang sesuai dengan kriteria pencarian atau filter Anda.</p>
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($laporanList as $laporan)
                    <x-card class="p-5 flex flex-col justify-between hover:shadow-md transition-shadow" dusk="card-laporan-{{ $laporan->id }}">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-mono text-xs font-bold text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-100">
                                    {{ $laporan->nomor_tiket }}
                                </span>
                                <x-badge-status :status="$laporan->status" />
                            </div>

                            <h2 class="text-base font-bold text-slate-900 line-clamp-2">
                                <a href="{{ route('laporan.publik.show', $laporan->id) }}" dusk="link-detail-laporan-{{ $laporan->id }}" class="hover:text-[#0E7C86] transition-colors">
                                    {{ $laporan->judul }}
                                </a>
                            </h2>

                            <p class="text-xs text-slate-600 line-clamp-2">
                                {{ $laporan->deskripsi_kondisi }}
                            </p>

                            <div class="text-xs text-slate-500 space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span>{{ $laporan->kategori->nama_kategori ?? '-' }}</span>
                                    <span>&bull;</span>
                                    <span>Pelapor: <strong>{{ $laporan->warga->name ?? 'Warga' }}</strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                    <span>Kel. {{ $laporan->kelurahan->nama_kelurahan ?? '-' }}, Kec. {{ $laporan->kelurahan->kecamatan->nama_kecamatan ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 mt-4 border-t border-slate-100 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-400">
                                    {{ $laporan->created_at->translatedFormat('d M Y, H:i') }}
                                </span>
                                <a href="{{ route('laporan.publik.show', $laporan->id) }}" dusk="btn-detail-laporan-{{ $laporan->id }}" class="text-xs font-semibold text-[#0E7C86] hover:underline">
                                    Lihat Detail &rarr;
                                </a>
                            </div>

                            <!-- Widget Upvote Warga (PBI-40) -->
                            <x-upvote-button :laporan="$laporan" compact />
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($laporanList->hasPages())
                <div class="pt-4">
                    {{ $laporanList->links() }}
                </div>
            @endif
        @endif
    </div>
</x-warga-layout>

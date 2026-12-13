<x-warga-layout title="Detail Laporan Infrastruktur">
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <span class="font-mono text-xs font-bold text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-100">
                        {{ $laporan->nomor_tiket }}
                    </span>
                    <x-badge-status :status="$laporan->status" />
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $laporan->prioritas === 'tinggi' ? 'bg-rose-100 text-rose-700' : ($laporan->prioritas === 'sedang' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                        Prioritas {{ ucfirst($laporan->prioritas) }}
                    </span>
                </div>
                <h1 class="text-2xl font-bold text-[#1F3A5F] tracking-tight">{{ $laporan->judul }}</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Dilaporkan oleh <strong>{{ $laporan->warga->name ?? 'Warga' }}</strong> pada {{ $laporan->created_at->translatedFormat('l, d F Y - H:i') }} WIB
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('laporan.publik.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs sm:text-sm font-semibold transition-colors">
                    &larr; Kembali ke Daftar
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Foto, Deskripsi, Peta -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Panel Dukungan Warga / Upvote (PBI-40) -->
                <x-card class="p-5 sm:p-6 border-l-4 border-l-[#0E7C86]">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h2 class="text-sm font-bold text-[#1F3A5F]">Dukungan Warga (Upvote)</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Tunjukkan bahwa kerusakan infrastruktur ini mendesak dan berdampak bagi masyarakat sekitar.
                            </p>
                        </div>
                        <div class="sm:text-right">
                            <x-upvote-button :laporan="$laporan" compact />
                        </div>
                    </div>
                </x-card>

                <x-card class="p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h2 class="text-base font-bold text-slate-800">Foto Bukti Kerusakan</h2>
                        @if ($laporan->foto_bukti_sebelum)
                            <a href="{{ asset('storage/' . $laporan->foto_bukti_sebelum) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-800">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                <span>Buka Ukuran Asli</span>
                            </a>
                        @endif
                    </div>

                    <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-900 flex items-center justify-center max-h-96">
                        @if ($laporan->foto_bukti_sebelum)
                            <img src="{{ asset('storage/' . $laporan->foto_bukti_sebelum) }}" alt="{{ $laporan->judul }}" class="w-full h-auto object-contain max-h-96">
                        @else
                            <div class="py-12 text-slate-400 text-xs">Tidak ada foto bukti</div>
                        @endif
                    </div>

                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Deskripsi Kondisi Lapangan</h3>
                        <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $laporan->deskripsi_kondisi }}</p>
                    </div>

                    @if ($laporan->alasan_penolakan)
                        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl space-y-1">
                            <h4 class="text-xs font-bold text-rose-800 uppercase tracking-wider">Alasan Penolakan</h4>
                            <p class="text-sm text-rose-700">{{ $laporan->alasan_penolakan }}</p>
                        </div>
                    @endif
                </x-card>

                @if ($laporan->status === 'selesai')
                    <x-card class="p-6 space-y-4 border-2 border-emerald-100">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-base font-bold text-slate-800">Hasil Perbaikan Lapangan</h2>
                            @if ($laporan->selesai_at)
                                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                                    Tuntas: {{ $laporan->selesai_at->translatedFormat('d M Y') }}
                                </span>
                            @endif
                        </div>

                        @if ($laporan->foto_bukti_sesudah)
                            <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 max-h-72">
                                <img src="{{ asset('storage/' . $laporan->foto_bukti_sesudah) }}" alt="Foto Sesudah" class="w-full h-auto object-cover max-h-72">
                            </div>
                        @endif

                        @if ($laporan->catatan_perbaikan)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                                <strong class="block text-slate-900 mb-1">Catatan Teknis Petugas:</strong>
                                {{ $laporan->catatan_perbaikan }}
                            </div>
                        @endif
                    </x-card>
                @endif

                <!-- Peta Lokasi -->
                <x-card class="p-6 space-y-3">
                    <h2 class="text-base font-bold text-slate-800">Titik Koordinat Lokasi</h2>
                    <div id="detailPublikMap" class="w-full h-64 rounded-xl border border-slate-200 overflow-hidden shadow-inner z-0"></div>
                    <div class="text-xs font-mono text-slate-500 flex items-center justify-between">
                        <span>Koordinat: {{ $laporan->latitude }}, {{ $laporan->longitude }}</span>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $laporan->latitude }},{{ $laporan->longitude }}" target="_blank" rel="noopener noreferrer" class="text-[#0E7C86] font-sans font-semibold hover:underline">
                            Buka Google Maps &rarr;
                        </a>
                    </div>
                </x-card>
            </div>

            <!-- Kolom Kanan: Metadata Wilayah & Jejak Status -->
            <div class="space-y-6">
                <x-card class="p-6 space-y-4">
                    <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2">Informasi Wilayah</h2>
                    <div class="text-xs space-y-2.5">
                        <div>
                            <span class="text-slate-400 block">Kategori Infrastruktur:</span>
                            <span class="font-semibold text-slate-800 text-sm">{{ $laporan->kategori->nama_kategori ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Kecamatan:</span>
                            <span class="font-semibold text-slate-800">{{ $laporan->kelurahan->kecamatan->nama_kecamatan ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Kelurahan:</span>
                            <span class="font-semibold text-slate-800">{{ $laporan->kelurahan->nama_kelurahan ?? '-' }}</span>
                        </div>
                    </div>
                </x-card>

                <x-card class="p-6 space-y-4">
                    <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2">Jejak Audit Status</h2>
                    <div class="space-y-4">
                        @forelse ($laporan->riwayatStatus as $riwayat)
                            <div class="relative pl-6 pb-4 border-l-2 border-[#0E7C86]/30 last:border-0 last:pb-0">
                                <span class="absolute -left-1.5 top-0.5 h-3 w-3 rounded-full bg-[#0E7C86] ring-4 ring-teal-50"></span>
                                <div class="text-xs font-bold text-slate-800 capitalize">{{ str_replace('_', ' ', $riwayat->status) }}</div>
                                <div class="text-xs text-slate-600 mt-0.5">{{ $riwayat->keterangan }}</div>
                                <div class="text-[10px] text-slate-400 mt-1">{{ $riwayat->created_at->translatedFormat('d M Y, H:i') }}</div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">Belum ada riwayat perubahan status.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const lat = {{ (float) $laporan->latitude }};
            const lng = {{ (float) $laporan->longitude }};
            const mapEl = document.getElementById('detailPublikMap');
            if (!mapEl || typeof L === 'undefined') return;

            const map = L.map('detailPublikMap').setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap | INFRA-DAYA'
            }).addTo(map);

            const popupContent = document.createElement('div');
            const b = document.createElement('b');
            b.textContent = @js($laporan->nomor_tiket);
            popupContent.appendChild(b);
            popupContent.appendChild(document.createElement('br'));
            popupContent.appendChild(document.createTextNode(@js($laporan->judul)));

            L.marker([lat, lng]).addTo(map)
                .bindPopup(popupContent)
                .openPopup();
        });
    </script>
    @endpush
</x-warga-layout>

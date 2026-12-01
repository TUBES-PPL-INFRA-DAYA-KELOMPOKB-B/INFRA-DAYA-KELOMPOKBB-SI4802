<x-admin-layout :title="'Detail Laporan Rekap (Mode Baca)'">
    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Header & Kembali ke Rekap -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200">
            <div class="flex items-center gap-3">
                <a
                    href="{{ $backToRekapUrl }}"
                    dusk="btn-kembali-rekap"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Rekap</span>
                </a>
                @if($laporan)
                    <span class="font-mono text-sm font-bold text-[#1F3A5F]" dusk="detail-nomor-tiket">{{ $laporan->nomor_tiket }}</span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <span dusk="badge-mode-baca" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    Mode Baca-Saja
                </span>
                @if($laporan)
                    <x-badge-status :status="$laporan->status" />
                @endif
            </div>
        </div>

        @if($loadFailed)
            <div dusk="detail-error-state" role="alert" class="bg-white p-8 rounded-2xl border border-rose-200 shadow-sm text-center space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Gagal Memuat Detail Laporan</h2>
                <p class="text-sm text-slate-600">Terjadi gangguan saat mengambil detail laporan. Silakan coba lagi atau kembali ke halaman rekap.</p>
                <div class="flex items-center justify-center gap-3">
                    <a href="{{ $retryUrl }}" dusk="btn-coba-lagi" class="px-4 py-2 rounded-xl bg-[#0E7C86] text-white text-sm font-semibold">Coba Lagi</a>
                    <a href="{{ $backToRekapUrl }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Kembali ke Rekap</a>
                </div>
            </div>
        @elseif($notFound || $laporan === null)
            <div dusk="rekap-detail-not-found" role="alert" class="bg-white p-8 rounded-2xl border border-amber-200 shadow-sm text-center space-y-4">
                <div class="inline-flex items-center justify-center h-14 w-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="text-lg font-bold text-slate-900">Laporan Tidak Ditemukan</h2>
                    <p class="text-sm text-slate-600">Laporan dengan ID yang diminta tidak tersedia atau telah dihapus.</p>
                </div>
                <div>
                    <a href="{{ $backToRekapUrl }}" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-[#0E7C86] hover:bg-[#0c6b74] text-white text-sm font-semibold">
                        Kembali ke Rekap
                    </a>
                </div>
            </div>
        @else
            @php
                $createdWib = $laporan->created_at?->copy()->setTimezone('Asia/Jakarta');
                $updatedWib = $laporan->updated_at?->copy()->setTimezone('Asia/Jakarta');
                $selesaiWib = $laporan->selesai_at?->copy()->setTimezone('Asia/Jakarta');
                $namaKategori = $laporan->kategori?->nama_kategori ?? 'Data kategori tidak tersedia';
                $namaKelurahan = $laporan->kelurahan?->nama_kelurahan;
                $namaKecamatan = $laporan->kelurahan?->kecamatan?->nama_kecamatan;
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-5">
                    <!-- Informasi Utama Laporan (Baca-Saja) -->
                    <x-card class="p-6 space-y-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-[#0E7C86] mb-1">
                                    {{ $isPimpinan ? 'Ringkasan Eksekutif Laporan' : 'Rincian Laporan Rekap' }}
                                </p>
                                <h2 class="text-xl font-bold text-[#1F3A5F]" dusk="detail-judul">{{ $laporan->judul }}</h2>
                            </div>
                            <span class="text-xs font-mono font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-md">{{ $laporan->nomor_tiket }}</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm pt-2 border-t border-slate-100">
                            <div>
                                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-0.5">Tanggal Laporan Dibuat</p>
                                <p class="font-semibold text-slate-800">{{ $createdWib ? $createdWib->locale('id')->translatedFormat('d F Y') : '-' }}</p>
                                <p class="text-slate-500 text-xs">{{ $createdWib ? 'Pukul ' . $createdWib->format('H:i') . ' WIB' : '' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-0.5">Terakhir Diperbarui</p>
                                <p class="font-semibold text-slate-800">{{ $updatedWib ? $updatedWib->locale('id')->translatedFormat('d F Y') : '-' }}</p>
                                <p class="text-slate-500 text-xs">{{ $updatedWib ? 'Pukul ' . $updatedWib->format('H:i') . ' WIB' : '' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-0.5">Kategori Infrastruktur</p>
                                <p class="font-semibold text-slate-800">{{ $namaKategori }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-0.5">Wilayah Lokasi</p>
                                @if($namaKelurahan && $namaKecamatan)
                                    <p class="font-semibold text-slate-800">Kel. {{ $namaKelurahan }}</p>
                                    <p class="text-xs text-slate-500">Kec. {{ $namaKecamatan }}</p>
                                @else
                                    <p class="font-semibold text-amber-700">Data wilayah tidak tersedia</p>
                                @endif
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Deskripsi Kondisi Kerusakan</p>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-sm text-slate-700 leading-relaxed whitespace-pre-wrap" dusk="detail-deskripsi">{{ $laporan->deskripsi_kondisi }}</div>
                        </div>

                        @if($laporan->latitude !== null && $laporan->longitude !== null)
                            <div class="grid grid-cols-2 gap-3">
                                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Latitude</p>
                                    <p class="font-mono text-sm text-slate-700">{{ number_format((float) $laporan->latitude, 8) }}</p>
                                </div>
                                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Longitude</p>
                                    <p class="font-mono text-sm text-slate-700">{{ number_format((float) $laporan->longitude, 8) }}</p>
                                </div>
                            </div>
                        @endif

                        @if($laporan->alasan_penolakan)
                            <div class="bg-rose-50 border border-rose-200 rounded-xl p-4">
                                <p class="text-xs font-bold text-rose-700 uppercase tracking-wide mb-1">Alasan Penolakan</p>
                                <p class="text-sm text-rose-800">{{ $laporan->alasan_penolakan }}</p>
                            </div>
                        @endif

                        @if($laporan->catatan_perbaikan)
                            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
                                <p class="text-xs font-bold text-emerald-700 uppercase tracking-wide mb-1">Catatan Penyelesaian</p>
                                <p class="text-sm text-emerald-800">{{ $laporan->catatan_perbaikan }}</p>
                            </div>
                        @endif
                    </x-card>

                    <!-- Foto Bukti (Baca-Saja) -->
                    @if($laporan->foto_bukti_sebelum || $laporan->foto_bukti_sesudah)
                        <x-card class="p-5 space-y-4">
                            <h3 class="text-sm font-bold text-slate-700">Dokumentasi Foto Laporan</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @if($laporan->foto_bukti_sebelum)
                                    <div>
                                        <p class="text-xs font-semibold text-slate-500 mb-2">Foto Sebelum Penanganan</p>
                                        <img
                                            src="{{ asset('storage/' . $laporan->foto_bukti_sebelum) }}"
                                            alt="Foto bukti sebelum {{ $laporan->nomor_tiket }}"
                                            class="w-full h-56 object-cover rounded-xl border border-slate-200 bg-slate-100"
                                        >
                                    </div>
                                @endif
                                @if($laporan->foto_bukti_sesudah)
                                    <div>
                                        <p class="text-xs font-semibold text-slate-500 mb-2">Foto Sesudah Penanganan</p>
                                        <img
                                            src="{{ asset('storage/' . $laporan->foto_bukti_sesudah) }}"
                                            alt="Foto bukti sesudah {{ $laporan->nomor_tiket }}"
                                            class="w-full h-56 object-cover rounded-xl border border-slate-200 bg-slate-100"
                                        >
                                    </div>
                                @endif
                            </div>
                        </x-card>
                    @endif

                    <!-- Riwayat Perubahan Status (Baca-Saja) -->
                    @if($laporan->riwayatStatus->isNotEmpty())
                        <x-card class="p-5">
                            <h3 class="text-sm font-bold text-slate-700 mb-4">Riwayat Perubahan Status</h3>
                            <div class="space-y-3">
                                @foreach($laporan->riwayatStatus as $riwayat)
                                    @php
                                        $riwayatWib = $riwayat->created_at?->copy()->setTimezone('Asia/Jakarta');
                                    @endphp
                                    <div class="flex items-start gap-3 pb-3 border-b border-slate-100 last:border-b-0 last:pb-0">
                                        <div class="mt-0.5">
                                            <x-badge-status :status="$riwayat->status" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm text-slate-700">{{ $riwayat->keterangan ?? '-' }}</p>
                                            <p class="text-xs text-slate-400 mt-0.5">
                                                {{ $riwayatWib ? $riwayatWib->locale('id')->translatedFormat('d M Y, H:i') . ' WIB' : '' }}
                                                @if($riwayat->user?->name)
                                                    • oleh {{ $riwayat->user->name }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-card>
                    @endif
                </div>

                <!-- Kolom Kanan: Ringkasan Status & Informasi Baca-Saja -->
                <div class="space-y-5">
                    <x-card class="p-5 space-y-3">
                        <h3 class="text-sm font-bold text-slate-700">Status & Prioritas</h3>
                        <div class="space-y-2.5 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Status Terbaru</span>
                                <x-badge-status :status="$laporan->status" />
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Prioritas</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ ucfirst($laporan->prioritas ?? 'Belum ditentukan') }}
                                </span>
                            </div>
                            @if($selesaiWib)
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Tanggal Selesai</span>
                                    <span class="text-xs font-semibold text-emerald-700">{{ $selesaiWib->format('d/m/Y H:i') }} WIB</span>
                                </div>
                            @endif
                        </div>
                    </x-card>

                    @if($laporan->disposisi)
                        <x-card class="p-5 space-y-2">
                            <h3 class="text-sm font-bold text-slate-700">Informasi Penugasan</h3>
                            <div class="text-xs space-y-1.5 text-slate-600">
                                <div><span class="text-slate-400">No. Surat Tugas:</span> <span class="font-mono font-semibold text-slate-800">{{ $laporan->disposisi->nomor_surat_tugas }}</span></div>
                                <div><span class="text-slate-400">Petugas:</span> <span class="font-semibold text-slate-800">{{ $laporan->disposisi->petugas?->name ?? '-' }}</span></div>
                                <div><span class="text-slate-400">Status Penugasan:</span> <span class="font-semibold text-slate-800">{{ ucfirst(str_replace('_', ' ', $laporan->disposisi->status_penugasan ?? '-')) }}</span></div>
                            </div>
                        </x-card>
                    @endif

                    @if($laporan->umpanBalik)
                        <x-card class="p-5 space-y-2">
                            <h3 class="text-sm font-bold text-slate-700">Umpan Balik Pelapor</h3>
                            <div class="text-sm font-bold text-amber-600">Rating: {{ $laporan->umpanBalik->rating }} / 5</div>
                            @if($laporan->umpanBalik->komentar)
                                <p class="text-xs text-slate-600 italic">"{{ $laporan->umpanBalik->komentar }}"</p>
                            @endif
                        </x-card>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>

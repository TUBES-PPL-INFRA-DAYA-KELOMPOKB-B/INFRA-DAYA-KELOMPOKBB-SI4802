<x-admin-layout :title="'Rincian Laporan Kategori'">
    <div class="space-y-6">
        <!-- Header & Kembali ke Rekapitulasi -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200">
            <div class="flex items-center gap-3">
                <a
                    href="{{ $backToSummaryUrl }}"
                    dusk="btn-kembali-rekap-kategori"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Rekapitulasi</span>
                </a>
                @if($kategoriMeta)
                    <h1 class="text-xl font-extrabold text-[#1F3A5F]" dusk="detail-kategori-nama">
                        {{ $kategoriMeta['nama_kategori'] }}
                    </h1>
                @endif
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                Mode Baca-Saja
            </span>
        </div>

        @if($notFound)
            <div dusk="rekap-kategori-detail-not-found" role="alert" class="bg-white p-8 rounded-2xl border border-amber-200 shadow-sm text-center space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Kategori Tidak Ditemukan</h2>
                <p class="text-sm text-slate-600">Kategori yang diminta tidak tersedia atau tidak valid.</p>
                <a href="{{ $backToSummaryUrl }}" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-[#0E7C86] text-white text-sm font-semibold">
                    Kembali ke Rekapitulasi
                </a>
            </div>
        @elseif(! empty($validationErrors))
            <div dusk="rekap-kategori-detail-validation-errors" role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                <h2 class="text-sm font-bold">Parameter Tidak Valid</h2>
                <ul class="list-disc list-inside text-xs">
                    @foreach($validationErrors as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            </div>
        @elseif($loadFailed)
            <div dusk="rekap-kategori-detail-error" role="alert" class="bg-white p-8 rounded-2xl border border-rose-200 shadow-sm text-center space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Gagal Memuat Rincian Kategori</h2>
                <p class="text-sm text-slate-600">Terjadi gangguan saat mengambil daftar laporan kategori.</p>
                <div class="flex items-center justify-center gap-3">
                    <a href="{{ $retryUrl }}" dusk="btn-coba-lagi" class="px-4 py-2 rounded-xl bg-[#0E7C86] text-white text-sm font-semibold">Coba Lagi</a>
                    <a href="{{ $backToSummaryUrl }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Kembali ke Rekapitulasi</a>
                </div>
            </div>
        @else
            <!-- Meta Banner -->
            <div dusk="detail-kategori-meta" class="bg-white px-5 py-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-teal-50 text-[#0E7C86] font-bold border border-teal-200/70" dusk="detail-kategori-periode">
                        Periode Aktif: {{ $activePeriodLabel }}
                    </span>
                    <span class="text-slate-600">Dasar Tanggal: <code class="bg-slate-100 px-1 py-0.5 rounded">created_at</code> • Status terbaru</span>
                </div>
                @if($updatedAtWib)
                    <div class="text-slate-500 font-medium">
                        Diperbarui: <span class="text-slate-700 font-semibold">{{ $updatedAtWib->locale('id')->translatedFormat('d F Y, H:i:s') }} WIB</span>
                    </div>
                @endif
            </div>

            <!-- Summary Cards for Selected Category (AC39-19) -->
            <div dusk="detail-kategori-summary" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-slate-500">Total Kategori</div>
                    <div class="mt-2 text-2xl font-extrabold text-[#1F3A5F]" dusk="detail-cat-total">{{ number_format($stats['total_laporan']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-sky-600">Menunggu Verifikasi</div>
                    <div class="mt-2 text-2xl font-extrabold text-sky-700">{{ number_format($stats['menunggu_verifikasi']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-amber-600">Diproses</div>
                    <div class="mt-2 text-2xl font-extrabold text-amber-700">{{ number_format($stats['diproses']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-emerald-600">Selesai</div>
                    <div class="mt-2 text-2xl font-extrabold text-emerald-700">{{ number_format($stats['selesai']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-rose-600">Ditolak</div>
                    <div class="mt-2 text-2xl font-extrabold text-rose-700">{{ number_format($stats['ditolak']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-slate-600">Distribusi</div>
                    <div class="mt-2 text-2xl font-extrabold text-slate-800">{{ $stats['persentase_distribusi_label'] }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold text-[#0E7C86]">Penyelesaian</div>
                    <div class="mt-2 text-2xl font-extrabold text-[#0E7C86]">{{ $stats['persentase_penyelesaian_label'] }}</div>
                </div>
            </div>

            <!-- Table List -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-slate-800 text-base">Daftar Laporan Kategori</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Menampilkan {{ $laporanList->firstItem() ?? 0 }} - {{ $laporanList->lastItem() ?? 0 }} dari total {{ $laporanList->total() }} laporan (20 per halaman)
                        </p>
                    </div>
                    <div class="text-xs text-slate-500">Halaman {{ $laporanList->currentPage() }} dari {{ $laporanList->lastPage() }}</div>
                </div>

                @if($laporanList->isEmpty())
                    <div dusk="rekap-kategori-detail-empty" class="p-12 text-center space-y-2">
                        <h3 class="text-base font-bold text-slate-800">Tidak ada laporan pada kategori ini dalam periode yang dipilih</h3>
                        <p class="text-sm text-slate-500">Tidak ditemukan aduan untuk kategori {{ $kategoriMeta['nama_kategori'] }} pada periode {{ $activePeriodLabel }}.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table dusk="rekap-kategori-detail-table" class="w-full text-left text-sm text-slate-700">
                            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3">Nomor Tiket</th>
                                    <th class="px-5 py-3">Tanggal Laporan</th>
                                    <th class="px-5 py-3">Judul</th>
                                    <th class="px-5 py-3">Kelurahan / Kecamatan</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($laporanList as $item)
                                    @php
                                        $createdWib = $item->created_at?->copy()->setTimezone('Asia/Jakarta');
                                        $namaKelurahan = $item->kelurahan?->nama_kelurahan;
                                        $namaKecamatan = $item->kelurahan?->kecamatan?->nama_kecamatan;
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition-colors" dusk="detail-row-{{ $item->id }}">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <span class="font-mono font-bold text-xs text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-200/60">
                                                {{ $item->nomor_tiket }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                            @if($createdWib)
                                                <div class="font-medium text-slate-800">{{ $createdWib->format('d/m/Y') }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $createdWib->format('H:i') }} WIB</div>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-xs font-medium text-slate-800">{{ $item->judul }}</td>
                                        <td class="px-5 py-3.5 text-xs">
                                            @if($namaKelurahan && $namaKecamatan)
                                                <div class="font-medium text-slate-800">Kel. {{ $namaKelurahan }}</div>
                                                <div class="text-[11px] text-slate-500">Kec. {{ $namaKecamatan }}</div>
                                            @else
                                                <span class="italic text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">Data wilayah tidak tersedia</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <x-badge-status :status="$item->status" />
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                            <a
                                                href="{{ route($detailShowRouteName, ['id' => $item->id, 'tanggal_mulai' => $activePeriod['tanggal_mulai'], 'tanggal_akhir' => $activePeriod['tanggal_akhir']]) }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-[#0E7C86] bg-teal-50 hover:bg-teal-100 border border-teal-200/70"
                                            >
                                                <span>Lihat Detail</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div dusk="rekap-kategori-detail-pagination" class="px-6 py-4 border-t border-slate-100">
                        {{ $laporanList->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-admin-layout>

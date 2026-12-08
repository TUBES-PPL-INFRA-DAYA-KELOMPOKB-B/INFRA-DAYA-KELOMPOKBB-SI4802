<x-admin-layout :title="'Rekapitulasi & Ekspor Laporan'">
    <div
        class="space-y-6"
        x-data="rekapExportDialog({
            appliedMulai: @js($activePeriod['tanggal_mulai'] ?? ''),
            appliedAkhir: @js($activePeriod['tanggal_akhir'] ?? ''),
            appliedLabel: @js($activePeriodLabel ?? ''),
            endpointUrl: @js($exportDialogRoute ?? route($isPimpinan ? 'pimpinan.rekap.ekspor' : 'admin.rekap.ekspor')),
            loginUrl: @js(route('login'))
        })"
    >
        <!-- Page Header -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 text-xs font-bold tracking-wider text-[#0E7C86] mb-1">
                    <span>{{ $isPimpinan ? 'Pimpinan Eksekutif' : 'Admin DSDABM' }}</span>
                    <span>•</span>
                    <span>Fase 11</span>
                    <span>•</span>
                    <span>Rekap Laporan Periodik</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[#1F3A5F] tracking-tight">Rekapitulasi & Ekspor Laporan</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Pantau rekap laporan kerusakan infrastruktur Kota Bandung berdasarkan periode tanggal pembuatan laporan (<code class="text-xs bg-slate-100 px-1 py-0.5 rounded">created_at</code>) dalam WIB.
                </p>
            </div>
            @if(! $loadFailed)
                <div class="flex flex-wrap items-center gap-3">
                    @if($activePeriod !== null)
                        <button
                            type="button"
                            @click="openDialog()"
                            dusk="btn-open-export-dialog"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1F3A5F] hover:bg-[#162b47] text-white font-semibold text-sm shadow-sm transition-all focus:ring-2 focus:ring-[#1F3A5F] focus:ring-offset-2"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Ekspor</span>
                        </button>
                    @endif

                    <a
                        href="{{ $exportExcelRoute }}"
                        dusk="btn-export-excel"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow-sm transition-all focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                    >
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM6 20V4h7v5h5v11H6zm8.5-7.5l-2 3.5 2 3.5h-1.8l-1.2-2.3-1.2 2.3H8.5l2-3.5-2-3.5h1.8l1.2 2.3 1.2-2.3h1.8z"/>
                        </svg>
                        <span>Unduh Excel (.xlsx)</span>
                    </a>

                    <a
                        href="{{ $exportPdfRoute }}"
                        target="_blank"
                        dusk="btn-export-pdf"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm shadow-sm transition-all focus:ring-2 focus:ring-rose-500 focus:ring-offset-2"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-6 4h4"/>
                        </svg>
                        <span>Cetak PDF (.pdf)</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- Validation Errors Alert (AC37-04, TC37-06, TC37-07, TC37-08, TC37-27) -->
        @if(! empty($validationErrors))
            <div dusk="rekap-validation-errors" role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800">
                <div class="flex items-start gap-3">
                    <svg class="h-5 w-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-rose-900">Input Rekap Tidak Valid</h3>
                        <ul class="list-disc list-inside text-xs text-rose-700 space-y-0.5">
                            @foreach($validationErrors as $errorMsg)
                                <li>{{ $errorMsg }}</li>
                            @endforeach
                        </ul>
                        @if($activePeriod !== null)
                            <p class="text-xs text-rose-700 pt-1">Periode baru tidak diterapkan. Rekap tetap menampilkan periode valid sebelumnya.</p>
                        @else
                            <p class="text-xs text-rose-700 pt-1">Permintaan ditolak. Silakan perbaiki tanggal atau nomor halaman, atau pilih Reset untuk kembali ke periode awal.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- Periode Aktif, Dasar Tanggal, & Waktu Pembaruan (AC37-19, TC37-29) -->
        @if(! $loadFailed && $activePeriod !== null)
            <div dusk="rekap-meta-banner" class="bg-white px-5 py-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-teal-50 text-[#0E7C86] font-bold border border-teal-200/70" dusk="rekap-periode-aktif">
                            Periode Aktif: {{ $activePeriodLabel }}
                        </span>
                    </div>
                    <div class="text-slate-600" dusk="rekap-dasar-tanggal">
                        <span class="font-semibold text-slate-700">Dasar Tanggal:</span> Tanggal pembuatan laporan (<code class="bg-slate-100 px-1 py-0.5 rounded">created_at</code>)
                    </div>
                    <div class="text-slate-600" dusk="rekap-dasar-status">
                        <span class="font-semibold text-slate-700">Status:</span> Menggunakan status terbaru laporan
                    </div>
                </div>
                @if($updatedAtWib)
                    <div class="text-slate-500 font-medium whitespace-nowrap" dusk="rekap-waktu-pembaruan">
                        Diperbarui: <span class="text-slate-700 font-semibold">{{ $updatedAtWib->locale('id')->translatedFormat('d F Y, H:i:s') }} WIB</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- Failure State Panel (AC37-18, AC37-21, TC37-22, TC37-23) -->
        @if($loadFailed)
            <div dusk="rekap-error-state" role="alert" class="bg-white p-8 rounded-2xl border border-rose-200 shadow-sm text-center space-y-4">
                <div class="inline-flex items-center justify-center h-14 w-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="text-lg font-bold text-slate-900">Gagal Memuat Data Rekap</h2>
                    <p class="text-sm text-slate-600 max-w-lg mx-auto">
                        Terjadi gangguan saat mengambil data laporan dari server. Kegagalan ini tidak ditampilkan sebagai periode kosong.
                    </p>
                    @if(! empty($filters['tanggal_mulai']) && ! empty($filters['tanggal_akhir']))
                        <p class="text-xs text-slate-500 pt-1">
                            Periode yang diminta: {{ $filters['tanggal_mulai'] }} s.d. {{ $filters['tanggal_akhir'] }} (WIB)
                        </p>
                    @endif
                </div>
                <div class="flex items-center justify-center gap-3 pt-2">
                    <a
                        href="{{ $retryUrl }}"
                        dusk="btn-coba-lagi"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0E7C86] hover:bg-[#0c6b74] text-white text-sm font-semibold shadow-sm transition-all"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Coba Lagi</span>
                    </a>
                    <a
                        href="{{ $resetRoute }}"
                        dusk="btn-reset-error"
                        class="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors"
                    >
                        Reset
                    </a>
                </div>
            </div>
        @endif

        <!-- Metric KPI Cards (AC37-08, AC37-09, AC37-10, AC37-11) -->
        @if(! $loadFailed && $stats !== null)
            <div dusk="rekap-summary-cards" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                <!-- Total -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm" dusk="card-stat-total">
                    <div class="text-[11px] font-bold tracking-wider text-slate-500">Total Laporan</div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold text-[#1F3A5F]" dusk="stat-total">{{ number_format($stats['total']) }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Total Sesuai Filter</span>
                    </div>
                </div>

                <!-- Menunggu Verifikasi -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm" dusk="card-stat-menunggu">
                    <div class="text-[11px] font-bold tracking-wider text-sky-600">Menunggu Verifikasi</div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold text-sky-700" dusk="stat-menunggu">{{ number_format($stats['menunggu']) }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200">Antrean</span>
                    </div>
                </div>

                <!-- Diproses -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm" dusk="card-stat-diproses">
                    <div class="text-[11px] font-bold tracking-wider text-amber-600">Diproses</div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold text-amber-700" dusk="stat-diproses">{{ number_format($stats['diproses']) }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">Sedang Diproses</span>
                    </div>
                </div>

                <!-- Selesai -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm" dusk="card-stat-selesai">
                    <div class="text-[11px] font-bold tracking-wider text-emerald-600">Selesai</div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold text-emerald-700" dusk="stat-selesai">{{ number_format($stats['selesai']) }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai Diperbaiki</span>
                    </div>
                </div>

                <!-- Ditolak -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm" dusk="card-stat-ditolak">
                    <div class="text-[11px] font-bold tracking-wider text-rose-600">Ditolak</div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold text-rose-700" dusk="stat-ditolak">{{ number_format($stats['ditolak']) }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                    </div>
                </div>

                <!-- Persentase Penyelesaian -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm" dusk="card-stat-persentase">
                    <div class="text-[11px] font-bold tracking-wider text-[#0E7C86]">Penyelesaian</div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold text-[#0E7C86]" dusk="stat-persentase">{{ $stats['persentase_label'] }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-teal-50 text-[#0E7C86] border border-teal-200">
                            {{ $stats['total'] === 0 ? 'Belum ada data' : 'Selesai / Total' }}
                        </span>
                    </div>
                </div>

                <!-- Kepuasan Warga (Fase 11) -->
                <div class="col-span-2 md:col-span-1 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-amber-500">Kepuasan Warga</div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <div class="flex items-center gap-1.5">
                            <span class="text-2xl font-extrabold text-slate-800">{{ $stats['avg_rating'] ?: '0.0' }}</span>
                            <svg class="h-5 w-5 text-amber-400 fill-current" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-500">Skala 5</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Filter Periode & Kriteria Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-[#0E7C86]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <h2 class="font-bold text-slate-800 text-base">Filter Periode & Kriteria Laporan</h2>
                </div>
                @if($activePeriod !== null)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                        Zona Waktu: WIB
                    </span>
                @endif
            </div>

            <form method="GET" action="{{ url()->current() }}" novalidate dusk="form-filter-rekap" class="space-y-4">
                @if($activePeriod !== null)
                    <input type="hidden" name="applied_mulai" value="{{ $activePeriod['tanggal_mulai'] }}">
                    <input type="hidden" name="applied_akhir" value="{{ $activePeriod['tanggal_akhir'] }}">
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Tanggal Mulai -->
                    <div>
                        <label for="tanggal_mulai" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Tanggal Mulai
                        </label>
                        <input
                            type="date"
                            id="tanggal_mulai"
                            name="tanggal_mulai"
                            value="{{ $filters['tanggal_mulai'] ?? '' }}"
                            class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent {{ isset($validationErrors['tanggal_mulai']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }}"
                        >
                        @isset($validationErrors['tanggal_mulai'])
                            <p class="text-xs text-rose-600 mt-1">{{ $validationErrors['tanggal_mulai'] }}</p>
                        @endisset
                    </div>

                    <!-- Tanggal Akhir -->
                    <div>
                        <label for="tanggal_akhir" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Tanggal Akhir
                        </label>
                        <input
                            type="date"
                            id="tanggal_akhir"
                            name="tanggal_akhir"
                            value="{{ $filters['tanggal_akhir'] ?? '' }}"
                            class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent {{ isset($validationErrors['tanggal_akhir']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }}"
                        >
                        @isset($validationErrors['tanggal_akhir'])
                            <p class="text-xs text-rose-600 mt-1">{{ $validationErrors['tanggal_akhir'] }}</p>
                        @endisset
                    </div>

                    <!-- Kecamatan -->
                    <div>
                        <label for="kecamatan_id" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Wilayah Kecamatan
                        </label>
                        <select
                            id="kecamatan_id"
                            name="kecamatan_id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                        >
                            <option value="">Semua Kecamatan</option>
                            @foreach($kecamatanList as $kec)
                                <option value="{{ $kec->id }}" {{ (string)($filters['kecamatan_id'] ?? '') === (string)$kec->id ? 'selected' : '' }}>
                                    {{ $kec->nama_kecamatan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Kategori -->
                    <div>
                        <label for="kategori_id" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Kategori Infrastruktur
                        </label>
                        <select
                            id="kategori_id"
                            name="kategori_id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach($kategoriList as $kat)
                                <option value="{{ $kat->id }}" {{ (string)($filters['kategori_id'] ?? '') === (string)$kat->id ? 'selected' : '' }}>
                                    {{ $kat->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="status" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Status Penanganan
                        </label>
                        <select
                            id="status"
                            name="status"
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                        >
                            <option value="">Semua Status</option>
                            <option value="menunggu_verifikasi" {{ ($filters['status'] ?? '') === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                            <option value="diproses" {{ ($filters['status'] ?? '') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                            <option value="selesai" {{ ($filters['status'] ?? '') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ ($filters['status'] ?? '') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>

                    <!-- Prioritas -->
                    <div>
                        <label for="prioritas" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Tingkat Prioritas
                        </label>
                        <select
                            id="prioritas"
                            name="prioritas"
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                        >
                            <option value="">Semua Prioritas</option>
                            <option value="tinggi" {{ ($filters['prioritas'] ?? '') === 'tinggi' ? 'selected' : '' }}>Tinggi</option>
                            <option value="sedang" {{ ($filters['prioritas'] ?? '') === 'sedang' ? 'selected' : '' }}>Sedang</option>
                            <option value="rendah" {{ ($filters['prioritas'] ?? '') === 'rendah' ? 'selected' : '' }}>Rendah</option>
                        </select>
                    </div>

                    <!-- Pencarian Kata Kunci -->
                    <div class="sm:col-span-2">
                        <label for="search" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                            Pencarian Kata Kunci
                        </label>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Cari Nomor Tiket, Judul, Deskripsi..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                        >
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a
                        href="{{ $resetRoute }}"
                        dusk="btn-reset-rekap"
                        class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:text-slate-800 hover:bg-slate-100 transition-colors"
                    >
                        Reset
                    </a>
                    <button
                        type="submit"
                        dusk="btn-terapkan-filter"
                        class="px-5 py-2.5 rounded-xl bg-[#0E7C86] hover:bg-[#0c6b74] text-white text-sm font-semibold shadow-sm transition-all focus:ring-2 focus:ring-[#0E7C86] focus:ring-offset-2 flex items-center gap-2"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Tampilkan</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabel Rekap Laporan (AC37-12..AC37-15, AC37-18) -->
        @if(! $loadFailed && $laporanList !== null)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-slate-800 text-base">Daftar Laporan Periode Aktif</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Menampilkan {{ $laporanList->firstItem() ?? 0 }} - {{ $laporanList->lastItem() ?? 0 }} dari total {{ $laporanList->total() }} laporan (20 per halaman)
                        </p>
                    </div>
                    <div class="text-xs text-slate-500">
                        Halaman {{ $laporanList->currentPage() }} dari {{ $laporanList->lastPage() }}
                    </div>
                </div>

                @if($laporanList->isEmpty())
                    <div dusk="rekap-empty-state" class="p-12 text-center">
                        <div class="inline-flex items-center justify-center h-16 w-16 rounded-full bg-slate-100 text-slate-400 mb-4">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h4m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h4 class="text-base font-bold text-slate-800">Tidak ada laporan pada periode ini</h4>
                        <p class="text-sm text-slate-500 max-w-sm mx-auto mt-1">
                            Tidak ditemukan laporan kerusakan yang dibuat pada periode {{ $activePeriodLabel ?? 'yang dipilih' }}.
                        </p>
                        <div class="mt-4">
                            <a href="{{ $resetRoute }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider text-[#0E7C86] bg-teal-50 hover:bg-teal-100">
                                Reset Periode
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table dusk="rekap-table" class="w-full text-left text-sm text-slate-700">
                            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3">Nomor Tiket</th>
                                    <th class="px-5 py-3">Tanggal Laporan</th>
                                    <th class="px-5 py-3">Judul</th>
                                    <th class="px-5 py-3">Kategori</th>
                                    <th class="px-5 py-3">Kelurahan / Kecamatan</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($laporanList as $item)
                                    @php
                                        $createdWib = $item->created_at?->copy()->setTimezone('Asia/Jakarta');
                                        $namaKategori = $item->kategori?->nama_kategori ?? 'Data kategori tidak tersedia';
                                        $namaKelurahan = $item->kelurahan?->nama_kelurahan;
                                        $namaKecamatan = $item->kelurahan?->kecamatan?->nama_kecamatan;
                                        if ($namaKelurahan && $namaKecamatan) {
                                            $wilayahText = "Kel. {$namaKelurahan}, Kec. {$namaKecamatan}";
                                        } elseif ($namaKelurahan) {
                                            $wilayahText = "Kel. {$namaKelurahan} — Data wilayah tidak tersedia";
                                        } else {
                                            $wilayahText = 'Data wilayah tidak tersedia';
                                        }
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition-colors" dusk="row-laporan-{{ $item->id }}">
                                        <!-- Nomor Tiket -->
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <span class="font-mono font-bold text-xs text-[#0E7C86] bg-teal-50 px-2.5 py-1 rounded-md border border-teal-200/60">
                                                {{ $item->nomor_tiket }}
                                            </span>
                                        </td>

                                        <!-- Tanggal Laporan -->
                                        <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                            @if($createdWib)
                                                <div class="font-medium text-slate-800">{{ $createdWib->format('d/m/Y') }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $createdWib->format('H:i') }} WIB</div>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>

                                        <!-- Judul -->
                                        <td class="px-5 py-3.5">
                                            <div class="font-medium text-slate-800 text-xs max-w-xs" title="{{ $item->judul }}">
                                                {{ $item->judul }}
                                            </div>
                                        </td>

                                        <!-- Kategori -->
                                        <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                            @if($item->kategori?->nama_kategori)
                                                <span class="font-medium text-slate-700">{{ $namaKategori }}</span>
                                            @else
                                                <span class="italic text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">{{ $namaKategori }}</span>
                                            @endif
                                        </td>

                                        <!-- Kelurahan / Kecamatan -->
                                        <td class="px-5 py-3.5 text-xs">
                                            @if($namaKelurahan && $namaKecamatan)
                                                <div class="font-medium text-slate-800">Kel. {{ $namaKelurahan }}</div>
                                                <div class="text-[11px] text-slate-500">Kec. {{ $namaKecamatan }}</div>
                                            @else
                                                <span class="italic text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">{{ $wilayahText }}</span>
                                            @endif
                                        </td>

                                        <!-- Status -->
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <x-badge-status :status="$item->status" />
                                        </td>

                                        <!-- Aksi -->
                                        <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                            <a
                                                href="{{ route($showRouteName, array_merge(['id' => $item->id], $returnQueryParams)) }}"
                                                dusk="btn-detail-{{ $item->id }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#0E7C86] bg-teal-50 hover:bg-teal-100 border border-teal-200/70 transition-colors"
                                            >
                                                <span>Lihat Detail</span>
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div dusk="rekap-pagination" class="px-6 py-4 border-t border-slate-100">
                        {{ $laporanList->links() }}
                    </div>
                @endif
            </div>
        @endif

        <!-- PBI-38: Dialog Ekspor PDF / Excel -->
        @if(! $loadFailed && $activePeriod !== null)
            <div
                x-show="open"
                x-transition.opacity
                style="display: none;"
                role="dialog"
                aria-modal="true"
                aria-labelledby="export-dialog-title"
                dusk="export-dialog"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                @keydown.escape.window="if (!isSubmitting) closeDialog()"
            >
                <div
                    class="w-full max-w-lg bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden"
                    @click.stop
                >
                    <div class="px-6 py-4 bg-[#1F3A5F] text-white flex items-center justify-between">
                        <div>
                            <h3 id="export-dialog-title" class="text-base font-bold">Ekspor PDF / Excel</h3>
                            <p class="text-xs text-slate-200 mt-0.5">Unduh dokumen rekap lintas seluruh halaman sesuai filter.</p>
                        </div>
                        <button
                            type="button"
                            @click="closeDialog()"
                            :disabled="isSubmitting"
                            aria-label="Tutup dialog"
                            class="text-slate-300 hover:text-white disabled:opacity-50 p-1 rounded-lg"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <!-- Periode Aktif yang Sudah Diterapkan (AC38-03) -->
                        <div class="p-3.5 rounded-xl bg-teal-50/70 border border-teal-200/80">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#0E7C86]">Periode Aktif yang Diterapkan (WIB)</div>
                            <div class="text-sm font-bold text-slate-800 mt-1" dusk="export-dialog-periode" x-text="appliedLabel || (appliedMulai + ' s.d. ' + appliedAkhir)"></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Berdasarkan tanggal pembuatan laporan (created_at)</div>
                        </div>

                        <!-- Error & Retry Banner (AC38-24, AC38-25) -->
                        <template x-if="errorMessage">
                            <div dusk="export-error-banner" role="alert" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-2">
                                <div class="font-bold" x-text="errorMessage"></div>
                                <template x-if="Object.keys(fieldErrors).length > 0">
                                    <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                                        <template x-for="(msgs, field) in fieldErrors" :key="field">
                                            <li x-text="Array.isArray(msgs) ? msgs[0] : msgs"></li>
                                        </template>
                                    </ul>
                                </template>
                                <div class="flex items-center gap-2 pt-1" x-show="canRetry || needsLogin">
                                    <button
                                        type="button"
                                        x-show="canRetry"
                                        @click="retryExport()"
                                        :disabled="isSubmitting"
                                        dusk="btn-export-retry"
                                        class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition-colors"
                                    >
                                        Coba Lagi
                                    </button>
                                    <a
                                        x-show="needsLogin"
                                        :href="loginUrl"
                                        class="px-3 py-1.5 rounded-lg bg-[#1F3A5F] text-white font-semibold text-xs"
                                    >
                                        Login Kembali
                                    </a>
                                </div>
                            </div>
                        </template>

                        <!-- Success Feedback -->
                        <template x-if="successMessage">
                            <div dusk="export-success-banner" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold" x-text="successMessage"></div>
                        </template>

                        <!-- Loading Indicator (AC38-22) -->
                        <div
                            x-show="isSubmitting"
                            style="display: none;"
                            dusk="export-loading-indicator"
                            class="flex items-center gap-2.5 p-3 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs font-semibold"
                        >
                            <svg class="animate-spin h-4 w-4 text-[#0E7C86]" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Sedang memproses dokumen ekspor... Mohon tunggu.</span>
                        </div>

                        <!-- Filter Kategori (AC38-04) -->
                        <div>
                            <label for="export_kategori_id" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                                Kategori Infrastruktur
                            </label>
                            <select
                                id="export_kategori_id"
                                x-model="kategoriId"
                                :disabled="isSubmitting"
                                dusk="export-select-kategori"
                                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                            >
                                <option value="">Semua Kategori</option>
                                @foreach($kategoriList as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filter Kecamatan (AC38-04) -->
                        <div>
                            <label for="export_kecamatan_id" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                                Wilayah Kecamatan
                            </label>
                            <select
                                id="export_kecamatan_id"
                                x-model="kecamatanId"
                                :disabled="isSubmitting"
                                dusk="export-select-kecamatan"
                                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent"
                            >
                                <option value="">Semua Kecamatan</option>
                                @foreach($kecamatanList as $kec)
                                    <option value="{{ $kec->id }}">{{ $kec->nama_kecamatan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Pilihan Format (AC38-04) -->
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                                Format Dokumen
                            </span>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition-colors"
                                    :class="format === 'pdf' ? 'border-[#0E7C86] bg-teal-50/60' : 'border-slate-200 hover:bg-slate-50'"
                                    dusk="export-format-pdf-label"
                                >
                                    <input
                                        type="radio"
                                        name="export_format"
                                        value="pdf"
                                        x-model="format"
                                        :disabled="isSubmitting"
                                        dusk="export-format-pdf"
                                        class="text-[#0E7C86] focus:ring-[#0E7C86]"
                                    >
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">PDF</div>
                                        <div class="text-[11px] text-slate-500">A4 Landscape (.pdf)</div>
                                    </div>
                                </label>

                                <label
                                    class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition-colors"
                                    :class="format === 'xlsx' ? 'border-[#0E7C86] bg-teal-50/60' : 'border-slate-200 hover:bg-slate-50'"
                                    dusk="export-format-xlsx-label"
                                >
                                    <input
                                        type="radio"
                                        name="export_format"
                                        value="xlsx"
                                        x-model="format"
                                        :disabled="isSubmitting"
                                        dusk="export-format-xlsx"
                                        class="text-[#0E7C86] focus:ring-[#0E7C86]"
                                    >
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">Excel</div>
                                        <div class="text-[11px] text-slate-500">Workbook (.xlsx)</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeDialog()"
                            :disabled="isSubmitting"
                            dusk="btn-export-batal"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:text-slate-800 hover:bg-slate-200/70 disabled:opacity-50 transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="submitExport()"
                            :disabled="isSubmitting"
                            dusk="btn-export-unduh"
                            class="px-5 py-2 rounded-xl bg-[#0E7C86] hover:bg-[#0c6b74] disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-semibold shadow-sm transition-all"
                        >
                            <span x-text="isSubmitting ? 'Memproses...' : 'Unduh'">Unduh</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            function rekapExportDialog(config) {
                return {
                    open: false,
                    appliedMulai: config.appliedMulai || '',
                    appliedAkhir: config.appliedAkhir || '',
                    appliedLabel: config.appliedLabel || '',
                    endpointUrl: config.endpointUrl,
                    loginUrl: config.loginUrl,
                    kategoriId: '',
                    kecamatanId: '',
                    format: 'pdf',
                    isSubmitting: false,
                    errorMessage: '',
                    fieldErrors: {},
                    canRetry: false,
                    needsLogin: false,
                    successMessage: '',
                    lastRequestParams: null,

                    openDialog() {
                        this.kategoriId = '';
                        this.kecamatanId = '';
                        this.format = 'pdf';
                        this.isSubmitting = false;
                        this.errorMessage = '';
                        this.fieldErrors = {};
                        this.canRetry = false;
                        this.needsLogin = false;
                        this.successMessage = '';
                        this.lastRequestParams = null;
                        this.open = true;
                    },

                    closeDialog() {
                        if (this.isSubmitting) {
                            return;
                        }
                        this.open = false;
                    },

                    async submitExport(overrideParams = null) {
                        if (this.isSubmitting) {
                            return;
                        }

                        const params = overrideParams || {
                            tanggal_mulai: this.appliedMulai,
                            tanggal_akhir: this.appliedAkhir,
                            kategori_id: this.kategoriId || '',
                            kecamatan_id: this.kecamatanId || '',
                            format: this.format || ''
                        };

                        this.lastRequestParams = { ...params };
                        this.isSubmitting = true;
                        this.errorMessage = '';
                        this.fieldErrors = {};
                        this.canRetry = false;
                        this.needsLogin = false;
                        this.successMessage = '';

                        try {
                            const query = new URLSearchParams();
                            query.set('tanggal_mulai', params.tanggal_mulai);
                            query.set('tanggal_akhir', params.tanggal_akhir);
                            if (params.kategori_id !== '') {
                                query.set('kategori_id', params.kategori_id);
                            }
                            if (params.kecamatan_id !== '') {
                                query.set('kecamatan_id', params.kecamatan_id);
                            }
                            query.set('format', params.format);

                            const response = await fetch(`${this.endpointUrl}?${query.toString()}`, {
                                method: 'GET',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json, application/pdf, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            });

                            if (response.status === 401) {
                                this.errorMessage = 'Sesi Anda telah berakhir. Silakan autentikasi ulang sebelum mengunduh dokumen.';
                                this.needsLogin = true;
                                return;
                            }

                            if (response.status === 403) {
                                this.errorMessage = 'Anda tidak memiliki kewenangan untuk mengekspor dokumen rekap.';
                                return;
                            }

                            if (response.status === 422) {
                                const payload = await response.json().catch(() => ({}));
                                this.errorMessage = payload.message || 'Filter atau format ekspor tidak valid.';
                                this.fieldErrors = payload.errors || {};
                                return;
                            }

                            if (!response.ok) {
                                const payload = await response.json().catch(() => ({}));
                                this.errorMessage = payload.message || 'Gagal mengekspor dokumen. Silakan coba lagi.';
                                this.canRetry = true;
                                return;
                            }

                            const contentType = (response.headers.get('Content-Type') || '').toLowerCase();
                            const isExpectedPdf = params.format === 'pdf' && contentType.includes('application/pdf');
                            const isExpectedXlsx = params.format === 'xlsx' && contentType.includes('spreadsheetml.sheet');

                            if (!isExpectedPdf && !isExpectedXlsx) {
                                this.errorMessage = 'Respons berkas ekspor tidak sesuai format yang diminta. Silakan coba lagi.';
                                this.canRetry = true;
                                return;
                            }

                            const blob = await response.blob();
                            if (!blob || blob.size === 0) {
                                this.errorMessage = 'Berkas ekspor kosong. Silakan coba lagi.';
                                this.canRetry = true;
                                return;
                            }

                            const disposition = response.headers.get('Content-Disposition') || '';
                            const match = disposition.match(/filename="?([^";]+)"?/i);
                            const filename = match ? match[1] : `rekap-laporan-periodik.${params.format}`;

                            const objectUrl = window.URL.createObjectURL(blob);
                            const link = document.createElement('a');
                            link.href = objectUrl;
                            link.download = filename;
                            document.body.appendChild(link);
                            link.click();
                            link.remove();
                            setTimeout(() => window.URL.revokeObjectURL(objectUrl), 1000);

                            this.successMessage = `Dokumen berhasil diunduh (${filename}).`;
                        } catch (error) {
                            this.errorMessage = 'Terjadi gangguan jaringan atau server saat mengekspor dokumen.';
                            this.canRetry = true;
                        } finally {
                            this.isSubmitting = false;
                        }
                    },

                    retryExport() {
                        if (this.lastRequestParams) {
                            this.submitExport(this.lastRequestParams);
                        } else {
                            this.submitExport();
                        }
                    }
                };
            }
        </script>
    @endpush
</x-admin-layout>

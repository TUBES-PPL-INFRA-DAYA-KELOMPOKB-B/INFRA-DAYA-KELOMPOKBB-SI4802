<x-admin-layout :title="'Rekapitulasi per Kategori'">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 text-xs font-bold tracking-wider text-[#0E7C86] mb-1">
                    <span>{{ $isPimpinan ? 'Pimpinan Eksekutif' : 'Admin DSDABM' }}</span>
                    <span>•</span>
                    <span>Rekapitulasi per Kategori</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[#1F3A5F] tracking-tight">Rekapitulasi Laporan per Kategori</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Bandingkan distribusi aduan dan persentase penyelesaian pada setiap kategori infrastruktur berdasarkan tanggal pembuatan laporan (<code class="text-xs bg-slate-100 px-1 py-0.5 rounded">created_at</code>) dalam WIB.
                </p>
            </div>
        </div>

        <!-- Validation Errors Alert -->
        @if(! empty($validationErrors))
            <div dusk="rekap-kategori-validation-errors" role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800">
                <div class="flex items-start gap-3">
                    <svg class="h-5 w-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-rose-900">Input Periode Tidak Valid</h3>
                        <ul class="list-disc list-inside text-xs text-rose-700 space-y-0.5">
                            @foreach($validationErrors as $errorMsg)
                                <li>{{ $errorMsg }}</li>
                            @endforeach
                        </ul>
                        @if($activePeriod !== null)
                            <p class="text-xs text-rose-700 pt-1">Periode baru tidak diterapkan. Rekapitulasi tetap menampilkan periode valid sebelumnya.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- Periode Aktif, Dasar Tanggal, Status Terbaru, Waktu Pembaruan (AC39-25) -->
        @if(! $loadFailed && $activePeriod !== null)
            <div dusk="rekap-kategori-meta-banner" class="bg-white px-5 py-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-teal-50 text-[#0E7C86] font-bold border border-teal-200/70" dusk="rekap-kategori-periode-aktif">
                        Periode Aktif: {{ $activePeriodLabel }}
                    </span>
                    <div class="text-slate-600">
                        <span class="font-semibold text-slate-700">Dasar Tanggal:</span> Tanggal pembuatan laporan (<code class="bg-slate-100 px-1 py-0.5 rounded">created_at</code>)
                    </div>
                    <div class="text-slate-600">
                        <span class="font-semibold text-slate-700">Status:</span> Menggunakan status terbaru laporan
                    </div>
                </div>
                @if($updatedAtWib)
                    <div class="text-slate-500 font-medium whitespace-nowrap" dusk="rekap-kategori-waktu-pembaruan">
                        Diperbarui: <span class="text-slate-700 font-semibold">{{ $updatedAtWib->locale('id')->translatedFormat('d F Y, H:i:s') }} WIB</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- Failure State Panel (AC39-22, TC39-28, TC39-29) -->
        @if($loadFailed)
            <div dusk="rekap-kategori-error-state" role="alert" class="bg-white p-8 rounded-2xl border border-rose-200 shadow-sm text-center space-y-4">
                <div class="inline-flex items-center justify-center h-14 w-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="text-lg font-bold text-slate-900">Gagal Memuat Rekapitulasi per Kategori</h2>
                    <p class="text-sm text-slate-600 max-w-lg mx-auto">
                        Terjadi gangguan saat mengambil atau mengelompokkan data laporan. Kegagalan ini tidak ditampilkan sebagai jumlah laporan nol.
                    </p>
                </div>
                <div class="flex items-center justify-center gap-3 pt-2">
                    <a href="{{ $retryUrl }}" dusk="btn-coba-lagi" class="px-5 py-2.5 rounded-xl bg-[#0E7C86] hover:bg-[#0c6b74] text-white text-sm font-semibold shadow-sm">
                        Coba Lagi
                    </a>
                    <a href="{{ $resetRoute }}" dusk="btn-reset-error" class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200">
                        Reset
                    </a>
                </div>
            </div>
        @endif

        <!-- Overall Summary Cards -->
        @if(! $loadFailed && $overall !== null)
            <div dusk="rekap-kategori-overall-cards" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-slate-500">Total Keseluruhan</div>
                    <div class="mt-2 text-2xl font-extrabold text-[#1F3A5F]" dusk="overall-total">{{ number_format($overall['total_laporan']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-sky-600">Menunggu Verifikasi</div>
                    <div class="mt-2 text-2xl font-extrabold text-sky-700" dusk="overall-menunggu">{{ number_format($overall['menunggu_verifikasi']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-amber-600">Diproses</div>
                    <div class="mt-2 text-2xl font-extrabold text-amber-700" dusk="overall-diproses">{{ number_format($overall['diproses']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-emerald-600">Selesai</div>
                    <div class="mt-2 text-2xl font-extrabold text-emerald-700" dusk="overall-selesai">{{ number_format($overall['selesai']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-rose-600">Ditolak</div>
                    <div class="mt-2 text-2xl font-extrabold text-rose-700" dusk="overall-ditolak">{{ number_format($overall['ditolak']) }}</div>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="text-[11px] font-bold tracking-wider text-[#0E7C86]">Penyelesaian Keseluruhan</div>
                    <div class="mt-2 text-2xl font-extrabold text-[#0E7C86]" dusk="overall-persentase">{{ $overall['persentase_penyelesaian_label'] }}</div>
                </div>
            </div>
        @endif

        <!-- Filter Periode Form -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <form method="GET" action="{{ url()->current() }}" novalidate dusk="form-filter-rekap-kategori" class="space-y-4">
                @if($activePeriod !== null)
                    <input type="hidden" name="applied_mulai" value="{{ $activePeriod['tanggal_mulai'] }}">
                    <input type="hidden" name="applied_akhir" value="{{ $activePeriod['tanggal_akhir'] }}">
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="tanggal_mulai" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Tanggal Mulai</label>
                        <input
                            type="date"
                            id="tanggal_mulai"
                            name="tanggal_mulai"
                            value="{{ $filters['tanggal_mulai'] ?? '' }}"
                            class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent {{ isset($validationErrors['tanggal_mulai']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }}"
                        >
                    </div>
                    <div>
                        <label for="tanggal_akhir" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Tanggal Akhir</label>
                        <input
                            type="date"
                            id="tanggal_akhir"
                            name="tanggal_akhir"
                            value="{{ $filters['tanggal_akhir'] ?? '' }}"
                            class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-[#0E7C86] focus:border-transparent {{ isset($validationErrors['tanggal_akhir']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }}"
                        >
                    </div>
                    <div class="lg:col-span-2 flex items-center justify-end gap-3">
                        <a href="{{ $resetRoute }}" dusk="btn-reset-rekap-kategori" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100">
                            Reset
                        </a>
                        <button type="submit" dusk="btn-terapkan-filter" class="px-5 py-2.5 rounded-xl bg-[#0E7C86] hover:bg-[#0c6b74] text-white text-sm font-semibold shadow-sm">
                            Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @if(! $loadFailed && $overall !== null)
            @if($noMasterAndNoReports)
                <!-- Tidak ada master kategori dan tidak ada laporan (TC39-09) -->
                <div dusk="rekap-kategori-no-master" class="bg-white p-10 rounded-2xl border border-slate-200/80 shadow-sm text-center space-y-2">
                    <h3 class="text-base font-bold text-slate-800">Data kategori belum tersedia</h3>
                    <p class="text-sm text-slate-500">Belum terdapat data master kategori infrastruktur maupun laporan pada periode ini.</p>
                </div>
            @else
                <!-- Grafik Jumlah Laporan per Kategori (AC39-14, AC39-15, AC39-16) -->
                <div dusk="rekap-kategori-chart-card" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="font-bold text-slate-800 text-base">Grafik Jumlah Laporan per Kategori</h2>
                            <p class="text-xs text-slate-500">Diurutkan alfabetis sesuai tabel rekapitulasi (dengan ID sebagai penentu tambahan).</p>
                        </div>
                        <span class="text-xs font-semibold text-slate-500">Total: {{ number_format($overall['total_laporan']) }} laporan</span>
                    </div>

                    @if($periodHasNoReports)
                        <div dusk="rekap-kategori-chart-empty" class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center space-y-1">
                            <div class="text-sm font-bold text-slate-700">Tidak ada laporan pada periode ini</div>
                            <p class="text-xs text-slate-500">Grafik menampilkan keadaan tanpa data. Seluruh kategori memiliki jumlah 0 laporan.</p>
                        </div>
                    @else
                        @php
                            $maxBarValue = max(1, collect($chartData)->max('total_laporan') ?? 1);
                            $duplicateNames = collect($rows)->countBy('nama_kategori')->filter(fn ($c) => $c > 1);
                        @endphp
                        <style>
                            @media (min-width: 640px) {
                                .rekap-chart-row {
                                    display: grid;
                                    grid-template-columns: 240px minmax(0, 1fr) 110px;
                                    align-items: center;
                                    gap: 1rem;
                                }
                                .rekap-chart-value {
                                    text-align: right;
                                }
                            }
                        </style>
                        <div dusk="rekap-kategori-chart" class="space-y-3" role="region" aria-label="Grafik jumlah laporan per kategori">
                            @foreach($chartData as $bar)
                                @php
                                    $widthPct = $bar['total_laporan'] > 0
                                        ? max(2, round(($bar['total_laporan'] / $maxBarValue) * 100, 1))
                                        : 0;
                                    $isDup = $duplicateNames->has($bar['nama_kategori']);
                                @endphp
                                <div dusk="chart-bar-{{ $bar['route_param'] }}" class="rekap-chart-row flex flex-col gap-2">
                                    <div class="text-xs font-semibold text-slate-700 break-words">
                                        <span>{{ $bar['nama_kategori'] }}</span>
                                        @if($isDup && $bar['kategori_id'] !== null)
                                            <span class="text-[10px] font-mono text-slate-400">(ID #{{ $bar['kategori_id'] }})</span>
                                        @endif
                                    </div>
                                    <div class="w-full min-w-0">
                                        <div
                                            class="w-full rounded-full overflow-hidden border border-slate-200"
                                            style="height: 18px; background-color: #f1f5f9;"
                                        >
                                            @if($bar['total_laporan'] > 0)
                                                <div
                                                    class="rounded-full"
                                                    style="height: 100%; width: {{ $widthPct }}%; background-color: {{ $bar['is_missing_group'] ? '#f59e0b' : '#0E7C86' }};"
                                                ></div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="rekap-chart-value text-xs font-bold text-slate-700 whitespace-nowrap">
                                        {{ number_format($bar['total_laporan']) }} ({{ $bar['persentase_distribusi_label'] }})
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Tabel Rekapitulasi per Kategori -->
                <div dusk="rekap-kategori-table-card" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-slate-800 text-base">Tabel Rekapitulasi per Kategori</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Menampilkan {{ count($rows) }} kelompok kategori (termasuk kategori dengan 0 laporan).</p>
                        </div>
                        @if($periodHasNoReports)
                            <span dusk="rekap-kategori-period-empty" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                Tidak ada laporan pada periode ini
                            </span>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table dusk="rekap-kategori-table" class="w-full text-left text-sm text-slate-700">
                            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3">Kategori</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                    <th class="px-4 py-3 text-right">Menunggu Verifikasi</th>
                                    <th class="px-4 py-3 text-right">Diproses</th>
                                    <th class="px-4 py-3 text-right">Selesai</th>
                                    <th class="px-4 py-3 text-right">Ditolak</th>
                                    <th class="px-4 py-3 text-right">Distribusi</th>
                                    <th class="px-4 py-3 text-right">Penyelesaian</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @php
                                    $dupNamesTable = collect($rows)->countBy('nama_kategori')->filter(fn ($c) => $c > 1);
                                @endphp
                                @foreach($rows as $row)
                                    <tr class="hover:bg-slate-50/80 transition-colors" dusk="row-kategori-{{ $row['route_param'] }}">
                                        <td class="px-5 py-3.5">
                                            @if($row['is_missing_group'])
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                    {{ $row['nama_kategori'] }}
                                                </span>
                                            @else
                                                <div class="font-semibold text-slate-800">{{ $row['nama_kategori'] }}</div>
                                                @if($dupNamesTable->has($row['nama_kategori']))
                                                    <div class="text-[11px] font-mono text-slate-400">ID #{{ $row['kategori_id'] }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-bold text-[#1F3A5F]" dusk="cell-total-{{ $row['route_param'] }}">
                                            {{ number_format($row['total_laporan']) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-sky-700 font-medium">
                                            {{ number_format($row['menunggu_verifikasi']) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-amber-700 font-medium">
                                            {{ number_format($row['diproses']) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-emerald-700 font-semibold">
                                            {{ number_format($row['selesai']) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-rose-700 font-medium">
                                            {{ number_format($row['ditolak']) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-semibold text-slate-700" dusk="cell-distribusi-{{ $row['route_param'] }}">
                                            {{ $row['persentase_distribusi_label'] }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-semibold text-[#0E7C86]" dusk="cell-penyelesaian-{{ $row['route_param'] }}">
                                            {{ $row['persentase_penyelesaian_label'] }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <a
                                                href="{{ route($showRouteName, ['kategori' => $row['route_param'], 'tanggal_mulai' => $activePeriod['tanggal_mulai'], 'tanggal_akhir' => $activePeriod['tanggal_akhir']]) }}"
                                                dusk="btn-lihat-laporan-{{ $row['route_param'] }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#0E7C86] bg-teal-50 hover:bg-teal-100 border border-teal-200/70 transition-colors"
                                            >
                                                <span>Lihat Laporan</span>
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-bold text-slate-800">
                                <tr>
                                    <td class="px-5 py-3.5">Total Keseluruhan</td>
                                    <td class="px-4 py-3.5 text-right text-[#1F3A5F]">{{ number_format($overall['total_laporan']) }}</td>
                                    <td class="px-4 py-3.5 text-right text-sky-700">{{ number_format($overall['menunggu_verifikasi']) }}</td>
                                    <td class="px-4 py-3.5 text-right text-amber-700">{{ number_format($overall['diproses']) }}</td>
                                    <td class="px-4 py-3.5 text-right text-emerald-700">{{ number_format($overall['selesai']) }}</td>
                                    <td class="px-4 py-3.5 text-right text-rose-700">{{ number_format($overall['ditolak']) }}</td>
                                    <td class="px-4 py-3.5 text-right">{{ $overall['total_laporan'] > 0 ? '100%' : '—' }}</td>
                                    <td class="px-4 py-3.5 text-right text-[#0E7C86]">{{ $overall['persentase_penyelesaian_label'] }}</td>
                                    <td class="px-5 py-3.5"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-admin-layout>

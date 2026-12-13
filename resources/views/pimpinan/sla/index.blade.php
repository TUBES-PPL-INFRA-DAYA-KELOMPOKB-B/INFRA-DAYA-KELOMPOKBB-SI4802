<x-admin-layout title="Dashboard SLA — Grafik Capaian SLA" header="Dashboard SLA">
    @php
        $ringkasan = $slaData['ringkasan'];
        $charts = $slaData['charts'];
        $kategoriDetail = $slaData['kategori_detail'];
        $activePeriode = old('periode', $periode['periode']);
    @endphp

    <div class="space-y-6">
        <!-- Header & Filter Periode (KF-31.4) -->
        <div class="rounded-2xl bg-white p-5 sm:p-6 shadow-sm border border-slate-200">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="rounded-md bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-xs font-bold text-blue-700 tracking-wider">
                            Role: {{ strtoupper(auth()->user()->role) }}
                        </span>
                        <span class="text-xs text-slate-400">&bull;</span>
                        <span class="text-xs font-semibold text-slate-500">SKF-11 Monitoring Kepatuhan SLA DSDABM Kota Bandung</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Grafik Capaian SLA
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Visualisasi persentase laporan terukur (Diproses &amp; Selesai) terhadap standar target waktu respons dan penyelesaian pada periode
                        <strong class="text-slate-800" dusk="active-periode-label">{{ $periode['label'] }}</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('sla.standar.index') }}"
                        dusk="link-standar-sla"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition-colors"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Standar Target Waktu</span>
                    </a>
                    <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-xs text-slate-600">
                        <span class="block text-[11px] text-slate-400">Endpoint JSON (KF-31.7)</span>
                        <span class="font-mono font-semibold text-slate-700" data-sla-endpoint="{{ $slaDataEndpoint }}">GET /sla/data</span>
                    </div>
                </div>
            </div>

            <!-- Form Filter Periode -->
            <form
                method="GET"
                action="{{ url()->current() }}"
                dusk="sla-filter-form"
                x-data="{ periode: '{{ $activePeriode }}' }"
                class="mt-5 pt-5 border-t border-slate-100"
            >
                @if ($errors->any())
                    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700" dusk="sla-filter-error">
                        <p class="font-bold mb-1">Parameter filter periode tidak valid:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <!-- Pilihan Periode (KF-31.4) -->
                    <div class="lg:col-span-4">
                        <label for="sla_periode" class="block text-xs font-bold text-slate-600 mb-1.5">Periode Laporan Dibuat</label>
                        <select
                            id="sla_periode"
                            name="periode"
                            dusk="sla-filter-periode"
                            x-model="periode"
                            class="w-full text-xs rounded-xl border-slate-300 bg-slate-50 focus:ring-2 focus:ring-blue-600 py-2.5 px-3 font-semibold text-slate-700"
                        >
                            <option value="7_hari">7 Hari Terakhir</option>
                            <option value="30_hari">30 Hari Terakhir (Default)</option>
                            <option value="bulan_ini">Bulan Ini</option>
                            <option value="kustom">Rentang Tanggal Kustom</option>
                        </select>
                    </div>

                    <!-- Rentang Tanggal Kustom -->
                    <div class="lg:col-span-2" x-show="periode === 'kustom'" x-cloak>
                        <label for="sla_tanggal_mulai" class="block text-xs font-bold text-slate-600 mb-1.5">Tanggal Mulai</label>
                        <input
                            type="date"
                            id="sla_tanggal_mulai"
                            name="tanggal_mulai"
                            dusk="sla-tanggal-mulai"
                            value="{{ old('tanggal_mulai', $periode['tanggal_mulai']) }}"
                            class="w-full text-xs rounded-xl border-slate-300 bg-white focus:ring-2 focus:ring-blue-600 py-2.5 px-3 font-semibold text-slate-700"
                        >
                    </div>

                    <div class="lg:col-span-2" x-show="periode === 'kustom'" x-cloak>
                        <label for="sla_tanggal_akhir" class="block text-xs font-bold text-slate-600 mb-1.5">Tanggal Akhir</label>
                        <input
                            type="date"
                            id="sla_tanggal_akhir"
                            name="tanggal_akhir"
                            dusk="sla-tanggal-akhir"
                            value="{{ old('tanggal_akhir', $periode['tanggal_akhir']) }}"
                            class="w-full text-xs rounded-xl border-slate-300 bg-white focus:ring-2 focus:ring-blue-600 py-2.5 px-3 font-semibold text-slate-700"
                        >
                    </div>

                    <!-- Tombol Terapkan & Reset -->
                    <div class="lg:col-span-4 flex items-center gap-2">
                        <button
                            type="submit"
                            dusk="sla-filter-submit"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            <span>Terapkan Filter</span>
                        </button>
                        <a
                            href="{{ url()->current() }}"
                            dusk="sla-filter-reset"
                            class="inline-flex items-center justify-center px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors"
                        >
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- 5 KARTU RINGKASAN CAPAIAN SLA & TUGAS TERLAMBAT (KF-31.1 & KF-32.8) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Kartu 1: Total Laporan Terukur -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2" dusk="card-total-terukur">
                <span class="text-xs font-bold tracking-wider text-slate-500">Total Laporan Terukur</span>
                <p class="text-3xl font-black text-slate-900" dusk="sla-total-terukur">{{ $ringkasan['total_terukur'] }}</p>
                <p class="text-[11px] text-slate-400">
                    Status Diproses &amp; Selesai (Menunggu/Ditolak tidak dihitung)
                </p>
            </div>

            <!-- Kartu 2: Memenuhi SLA -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2" dusk="card-memenuhi-sla">
                <span class="text-xs font-bold tracking-wider text-emerald-700">Memenuhi SLA</span>
                <p class="text-3xl font-black text-emerald-600" dusk="sla-memenuhi">{{ $ringkasan['memenuhi_sla'] }}</p>
                <p class="text-[11px] text-slate-400">
                    Selesai &le; target kategori &bull; Respons memenuhi: <strong class="text-slate-600">{{ $ringkasan['memenuhi_respon'] }}</strong>
                </p>
            </div>

            <!-- Kartu 3: Melewati SLA -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2" dusk="card-melewati-sla">
                <span class="text-xs font-bold tracking-wider text-amber-700">Melewati SLA</span>
                <p class="text-3xl font-black text-amber-600" dusk="sla-melewati">{{ $ringkasan['melewati_sla'] }}</p>
                <p class="text-[11px] text-slate-400">
                    Melewati target atau belum tuntas &bull; Respons lewat: <strong class="text-slate-600">{{ $ringkasan['melewati_respon'] }}</strong>
                </p>
            </div>

            <!-- Kartu 4: Capaian SLA Keseluruhan (%) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2" dusk="card-capaian-keseluruhan">
                <span class="text-xs font-bold tracking-wider text-blue-700">Capaian SLA Keseluruhan</span>
                <p class="text-3xl font-black {{ $ringkasan['has_data'] ? 'text-blue-600' : 'text-slate-400 text-2xl' }}" dusk="sla-capaian-persen">
                    {{ $ringkasan['capaian_label'] }}
                </p>
                <p class="text-[11px] text-slate-400">
                    SLA Respons: <strong class="text-slate-700" dusk="sla-capaian-respon">{{ $ringkasan['capaian_respon_label'] }}</strong>
                </p>
            </div>

            <!-- Kartu 5: Jumlah Laporan Terlambat Aktif (KF-32.8) -->
            <div class="rounded-2xl border border-rose-200 bg-rose-50/40 p-5 shadow-sm space-y-2" dusk="card-laporan-terlambat">
                <span class="text-xs font-bold tracking-wider text-rose-700">Laporan Terlambat</span>
                <p class="text-3xl font-black text-rose-600" dusk="sla-jumlah-terlambat">{{ $tugasTerlambat->total() }}</p>
                <p class="text-[11px] text-rose-700/80">
                    Status Diproses melewati target penyelesaian
                </p>
            </div>
        </div>

        <!-- VISUALISASI GRAFIK CAPAIAN SLA (KF-31.2, KF-31.3, KF-31.6) -->
        @if (! $ringkasan['has_data'])
            <x-card class="p-8 text-center space-y-2" dusk="sla-empty-state">
                <svg class="h-12 w-12 text-slate-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <h3 class="text-base font-bold text-slate-700">Tidak ada data pada periode ini</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Belum terdapat laporan terukur (berstatus Diproses atau Selesai) pada periode <strong>{{ $periode['label'] }}</strong>.
                    Ubah filter periode untuk meninjau capaian SLA rentang waktu lainnya.
                </p>
            </x-card>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" dusk="sla-charts-section">
                <!-- Grafik 1: Grafik Batang Capaian SLA (%) per Kategori (KF-31.2) -->
                <x-card class="lg:col-span-7 min-w-0 p-5 sm:p-6 space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">
                            Capaian SLA per Kategori (%)
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Perbandingan persentase SLA Respons dan SLA Penyelesaian per kategori infrastruktur (arah kursor untuk detail tooltip).
                        </p>
                    </div>
                    <div class="h-72 sm:h-80 relative w-full">
                        <canvas
                            id="slaCategoryBarChart"
                            dusk="sla-bar-chart"
                            data-rendered="false"
                            aria-label="Grafik Batang Capaian SLA per Kategori"
                            role="img"
                        ></canvas>
                    </div>
                </x-card>

                <!-- Grafik 2: Grafik Donat Proporsi Memenuhi vs Melewati SLA Penyelesaian (KF-31.3) -->
                <x-card class="lg:col-span-5 min-w-0 p-5 sm:p-6 space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">
                            Proporsi SLA Penyelesaian
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Perbandingan jumlah laporan yang memenuhi vs melewati target penyelesaian.
                        </p>
                    </div>
                    <div class="h-64 sm:h-72 relative flex items-center justify-center">
                        <canvas
                            id="slaComplianceDonutChart"
                            dusk="sla-donut-chart"
                            data-rendered="false"
                            aria-label="Grafik Donat Proporsi SLA Penyelesaian"
                            role="img"
                        ></canvas>
                    </div>
                    <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-center text-xs">
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-2">
                            <span class="text-[11px] text-emerald-700 block">Memenuhi SLA</span>
                            <strong class="text-emerald-700">{{ $ringkasan['memenuhi_sla'] }} ({{ $charts['donat_penyelesaian']['persen'][0] }}%)</strong>
                        </div>
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-2">
                            <span class="text-[11px] text-amber-700 block">Melewati SLA</span>
                            <strong class="text-amber-700">{{ $ringkasan['melewati_sla'] }} ({{ $charts['donat_penyelesaian']['persen'][1] }}%)</strong>
                        </div>
                    </div>
                </x-card>
            </div>
        @endif

        <!-- TABEL TUGAS TERLAMBAT (PBI-32: KF-32.1 s/d KF-32.7) -->
        @php
            $sortUrl = function (string $column) use ($sortBy, $sortDir): string {
                $nextDir = ($sortBy === $column && $sortDir === 'desc') ? 'asc' : 'desc';
                if ($sortBy !== $column && $column === 'kategori') {
                    $nextDir = 'asc';
                }

                return request()->fullUrlWithQuery(['sort' => $column, 'dir' => $nextDir, 'page' => 1]);
            };
            $sortIndicator = fn (string $column): string => $sortBy === $column ? ($sortDir === 'asc' ? '▲' : '▼') : '↕';
        @endphp

        <x-card class="p-5 sm:p-6 space-y-4" dusk="section-tugas-terlambat">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">Tabel Tugas Terlambat</h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700">
                            {{ $tugasTerlambat->total() }} terlambat
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Daftar laporan berstatus Diproses yang telah melewati target waktu penyelesaian kategorinya (10 data per halaman).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-slate-400 font-semibold mr-1">Urutkan:</span>
                    <a
                        href="{{ $sortUrl('keterlambatan') }}"
                        dusk="sort-keterlambatan"
                        class="px-2.5 py-1.5 rounded-lg font-semibold transition-colors {{ $sortBy === 'keterlambatan' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                    >
                        Keterlambatan {{ $sortIndicator('keterlambatan') }}
                    </a>
                    <a
                        href="{{ $sortUrl('tanggal_laporan') }}"
                        dusk="sort-tanggal"
                        class="px-2.5 py-1.5 rounded-lg font-semibold transition-colors {{ $sortBy === 'tanggal_laporan' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                    >
                        Tanggal Laporan {{ $sortIndicator('tanggal_laporan') }}
                    </a>
                    <a
                        href="{{ $sortUrl('kategori') }}"
                        dusk="sort-kategori"
                        class="px-2.5 py-1.5 rounded-lg font-semibold transition-colors {{ $sortBy === 'kategori' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                    >
                        Kategori {{ $sortIndicator('kategori') }}
                    </a>
                </div>
            </div>

            @if ($tugasTerlambat->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center" dusk="tugas-terlambat-empty">
                    <p class="text-sm font-bold text-slate-700">Tidak ada laporan terlambat</p>
                    <p class="text-xs text-slate-500 mt-1">
                        Seluruh laporan aktif saat ini masih berada dalam batas target waktu penyelesaian SLA.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs" dusk="table-tugas-terlambat">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3 font-bold whitespace-nowrap">Nomor Tiket</th>
                                <th class="py-3 px-3 font-bold">Judul</th>
                                <th class="py-3 px-3 font-bold">
                                    <a href="{{ $sortUrl('kategori') }}" class="inline-flex items-center gap-1 hover:text-slate-800">
                                        <span>Kategori</span>
                                        <span>{{ $sortIndicator('kategori') }}</span>
                                    </a>
                                </th>
                                <th class="py-3 px-3 font-bold">Kecamatan / Kelurahan</th>
                                <th class="py-3 px-3 font-bold">Petugas</th>
                                <th class="py-3 px-3 font-bold whitespace-nowrap">
                                    <a href="{{ $sortUrl('tanggal_laporan') }}" class="inline-flex items-center gap-1 hover:text-slate-800">
                                        <span>Tanggal Laporan</span>
                                        <span>{{ $sortIndicator('tanggal_laporan') }}</span>
                                    </a>
                                </th>
                                <th class="py-3 px-3 font-bold whitespace-nowrap">Target Selesai</th>
                                <th class="py-3 px-3 font-bold whitespace-nowrap">
                                    <a href="{{ $sortUrl('keterlambatan') }}" class="inline-flex items-center gap-1 hover:text-slate-800">
                                        <span>Lama Keterlambatan</span>
                                        <span>{{ $sortIndicator('keterlambatan') }}</span>
                                    </a>
                                </th>
                                <th class="py-3 px-3 font-bold text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($tugasTerlambat as $item)
                                @php
                                    $detailUrl = null;
                                    if (auth()->user()->isAdmin() && \Illuminate\Support\Facades\Route::has('admin.verifikasi.show')) {
                                        $detailUrl = route('admin.verifikasi.show', $item->id);
                                    } elseif (\Illuminate\Support\Facades\Route::has('tracking.publik')) {
                                        $detailUrl = route('tracking.publik', ['nomor_tiket' => $item->nomor_tiket]);
                                    }
                                @endphp
                                <tr class="hover:bg-rose-50/30 transition-colors" dusk="row-tugas-terlambat">
                                    <td class="py-3 px-3 font-mono font-bold whitespace-nowrap">
                                        @if ($detailUrl)
                                            <a href="{{ $detailUrl }}" class="text-blue-700 hover:underline" dusk="tiket-link-{{ $item->id }}">
                                                {{ $item->nomor_tiket }}
                                            </a>
                                        @else
                                            <span class="text-slate-800">{{ $item->nomor_tiket }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 font-semibold text-slate-900 min-w-[180px]">{{ $item->judul }}</td>
                                    <td class="py-3 px-3 text-slate-700">{{ $item->nama_kategori }}</td>
                                    <td class="py-3 px-3 text-slate-600 whitespace-nowrap">
                                        Kec. {{ $item->nama_kecamatan }} / Kel. {{ $item->nama_kelurahan }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-700 whitespace-nowrap">
                                        {{ $item->nama_petugas ?? 'Belum ditugaskan' }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-600 whitespace-nowrap">
                                        {{ $item->created_at_carbon->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-600 whitespace-nowrap">
                                        <span class="block font-medium">{{ $item->target_selesai_carbon->format('d/m/Y H:i') }}</span>
                                        <span class="text-[10px] text-slate-400">(&le; {{ $item->target_selesai_jam }} jam)</span>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700" dusk="keterlambatan-{{ $item->id }}">
                                            {{ $item->lama_keterlambatan }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <x-badge-status :status="$item->status" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($tugasTerlambat->hasPages())
                    <div class="pt-3 border-t border-slate-100" dusk="pagination-tugas-terlambat">
                        {{ $tugasTerlambat->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        <!-- TABEL RINCIAN CAPAIAN SLA PER KATEGORI & TARGET STANDAR (sla_standar) -->
        <x-card class="p-5 sm:p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Rincian Capaian &amp; Target Standar SLA per Kategori</h3>
                <p class="text-xs text-slate-500">
                    Mengacu pada tabel <code class="font-mono text-slate-700">sla_standar</code> (satuan jam kalender dari waktu laporan dibuat).
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" dusk="table-sla-kategori">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 font-bold">Kategori Infrastruktur</th>
                            <th class="py-3 px-4 font-bold text-center">Target Respons</th>
                            <th class="py-3 px-4 font-bold text-center">Target Selesai</th>
                            <th class="py-3 px-4 font-bold text-center">Terukur</th>
                            <th class="py-3 px-4 font-bold text-center">SLA Respons</th>
                            <th class="py-3 px-4 font-bold text-center">SLA Penyelesaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($kategoriDetail as $kat)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $kat['nama_kategori'] }}</td>
                                <td class="py-3 px-4 text-center font-semibold text-slate-600">&le; {{ $kat['target_respon_jam'] }} jam</td>
                                <td class="py-3 px-4 text-center font-semibold text-slate-600">&le; {{ $kat['target_selesai_jam'] }} jam</td>
                                <td class="py-3 px-4 text-center font-extrabold text-slate-800">{{ $kat['total_terukur'] }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-extrabold text-blue-600 block">{{ $kat['respon_label'] }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $kat['memenuhi_respon'] }}/{{ $kat['total_terukur'] }} laporan</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-extrabold text-emerald-600 block">{{ $kat['selesai_label'] }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $kat['memenuhi_selesai'] }}/{{ $kat['total_terukur'] }} laporan</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">Belum ada kategori infrastruktur terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    <script type="application/json" id="slaChartsPayload">@json($charts)</script>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script type="module" src="{{ asset('js/pimpinan-sla-chart.js') }}"></script>
    @endpush
</x-admin-layout>

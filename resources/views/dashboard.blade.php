@if (auth()->user()->isWarga())
    <x-warga-layout title="Dashboard Warga">
        <div class="space-y-8">
            <!-- Welcome Banner -->
            <div class="relative overflow-hidden rounded-xl bg-[#0A2240] border border-[#16375E] p-8 text-white shadow-sm">
                <!-- Subtle architectural grid texture -->
                <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 20px 20px;"></div>
                <div class="relative z-10 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1 text-xs font-semibold border border-white/15 text-[#F59E0B]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                        Portal Partisipasi Masyarakat
                    </span>
                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Selamat Datang, {{ auth()->user()->name }}!
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                        Bersama menjaga kenyamanan Kota Bandung. Laporkan setiap kerusakan jalan, saluran air tersumbat, atau penerangan jalan langsung kepada DSDABM Kota Bandung.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-button variant="amber" :href="route('warga.laporan.create', [], false)">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                            <span>Buat Laporan Baru</span>
                        </x-button>
                        <x-button variant="outline" class="border-white/30 text-white hover:bg-white/10" :href="route('peta.publik', [], false)">
                            Lihat Peta Masalah Kota
                        </x-button>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <x-card class="border-l-4 border-l-brand-navy">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Laporan Dikirim</p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-navy">{{ $stats['total'] }}</p>
                    <p class="mt-1 text-xs text-slate-400">Total laporan yang Anda ajukan</p>
                </x-card>

                <x-card class="border-l-4 border-l-slate-400">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Menunggu Verifikasi</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-700">{{ $stats['menunggu'] }}</p>
                    <p class="mt-1 text-xs text-slate-400">Sedang ditinjau admin DSDABM</p>
                </x-card>

                <x-card class="border-l-4 border-l-brand-amber">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Sedang Dikerjakan</p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-amber-dark">{{ $stats['diproses'] }}</p>
                    <p class="mt-1 text-xs text-slate-400">Dalam penanganan petugas</p>
                </x-card>

                <x-card class="border-l-4 border-l-emerald-500">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tuntas Diperbaiki</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $stats['selesai'] }}</p>
                    <p class="mt-1 text-xs text-slate-400">Selesai diperbaiki & siap dirating</p>
                </x-card>
            </div>

            <!-- Recent Reports -->
            <x-card title="Laporan Kerusakan Terbaru Anda" subtitle="Daftar laporan terkini beserta status progresnya">
                @if($recentReports->isEmpty())
                    <x-empty-state
                        title="Belum Ada Laporan Terkirim"
                        description="Anda belum mengajukan laporan kerusakan infrastruktur. Mulai laporkan fasilitas yang rusak di sekitar lingkungan Anda."
                        action-text="Buat Laporan Pertama"
                        :action-url="route('warga.laporan.create', [], false)"
                    />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($recentReports as $lap)
                            <div class="py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-mono text-xs font-bold text-[#1F3A5F]">{{ $lap->nomor_tiket }}</span>
                                        <x-badge-status :status="$lap->status" />
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $lap->judul }}</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        {{ $lap->kategori->nama_kategori ?? '-' }} &bull; Kel. {{ $lap->kelurahan->nama_kelurahan ?? '-' }}, Kec. {{ $lap->kelurahan->kecamatan->nama_kecamatan ?? '-' }}
                                    </p>
                                </div>
                                <a href="{{ route('warga.laporan.show', $lap->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition w-fit">
                                    <span>Lihat Detail</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </x-warga-layout>
@else
    <x-admin-layout title="Dashboard Eksekutif & Monitoring SLA" header="Dashboard Eksekutif">
        <div class="space-y-8">
            <!-- Header Eksekutif & Filter Periode -->
            <div class="rounded-xl bg-white p-6 shadow-sm border border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="rounded-md bg-blue-50 border border-blue-200 px-2 py-0.5 text-xs font-bold text-blue-700 tracking-wider">
                            Role: {{ strtoupper(auth()->user()->role) }}
                        </span>
                        <span class="text-xs text-slate-400">&bull;</span>
                        <span class="text-xs font-semibold text-blue-600">Monitoring Pelayanan Publik DSDABM</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900">
                        Dashboard Eksekutif &amp; Kinerja SLA
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pemantauan real-time respon verifikasi, kecepatan pengerjaan lapangan, dan indeks kepuasan warga Kota Bandung.
                    </p>
                </div>

                <!-- Form Filter Periode -->
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <label for="filter_days" class="text-xs font-bold text-slate-500 whitespace-nowrap">Periode:</label>
                    <select
                        name="days"
                        id="filter_days"
                        dusk="filter-periode-days"
                        onchange="this.form.submit()"
                        class="text-xs rounded-xl border-slate-300 focus:ring-2 focus:ring-blue-600 py-2 px-3 bg-slate-50 font-semibold text-slate-700"
                    >
                        <option value="" {{ empty($days) ? 'selected' : '' }}>Semua Data Historis</option>
                        <option value="30" {{ ($days ?? null) === 30 ? 'selected' : '' }}>30 Hari Terakhir</option>
                        <option value="90" {{ ($days ?? null) === 90 ? 'selected' : '' }}>90 Hari Terakhir</option>
                        <option value="365" {{ ($days ?? null) === 365 ? 'selected' : '' }}>1 Tahun Terakhir</option>
                    </select>
                </form>
            </div>

            <!-- 6 KARTU INDIKATOR KINERJA UTAMA (KPI CARDS) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                <!-- 1. Total Laporan Masuk -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm space-y-2">
                    <span class="text-xs font-bold tracking-wider text-slate-500">Total Laporan</span>
                    <p class="text-3xl font-black text-slate-900">{{ $metrics['total_laporan'] }}</p>
                    <div class="text-[11px] text-slate-400 flex items-center justify-between">
                        <span>Menunggu: <strong>{{ $metrics['menunggu'] }}</strong></span>
                        <span>Aktif: <strong>{{ $metrics['diproses'] }}</strong></span>
                    </div>
                </div>

                <!-- 2. Tingkat Penyelesaian -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm space-y-2">
                    <span class="text-xs font-bold tracking-wider text-emerald-700">Tingkat Tuntas</span>
                    <p class="text-3xl font-black text-emerald-600">{{ $metrics['persentase_selesai'] }}%</p>
                    <div class="text-[11px] text-slate-400">
                        {{ $metrics['selesai'] }} dari {{ $metrics['total_laporan'] }} masalah pulih
                    </div>
                </div>

                <!-- 3. Kepatuhan SLA Tenggat Waktu -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm space-y-2">
                    <span class="text-xs font-bold tracking-wider text-blue-600">Kepatuhan SLA</span>
                    <p class="text-3xl font-black text-blue-600">{{ $metrics['kepatuhan_sla'] }}%</p>
                    <div class="text-[11px] text-slate-400">
                        {{ $metrics['disposisi_tepat_waktu'] }} tugas tepat tenggat
                    </div>
                </div>

                <!-- 4. Kecepatan Verifikasi -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm space-y-2">
                    <span class="text-xs font-bold tracking-wider text-slate-500">Respon Verifikasi</span>
                    <p class="text-3xl font-black text-slate-800">
                        {{ $metrics['avg_verifikasi_jam'] }} <span class="text-xs font-bold text-slate-400">jam</span>
                    </p>
                    <div class="text-[11px] text-slate-400">
                        Standar SPM &le; 24 jam
                    </div>
                </div>

                <!-- 5. Durasi Penanganan Fisik -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm space-y-2">
                    <span class="text-xs font-bold tracking-wider text-amber-600">Durasi Perbaikan</span>
                    <p class="text-3xl font-black text-amber-600">
                        {{ $metrics['avg_penyelesaian_hari'] }} <span class="text-xs font-bold text-slate-400">hari</span>
                    </p>
                    <div class="text-[11px] text-slate-400">
                        Rata-rata tuntas fisik
                    </div>
                </div>

                <!-- 6. Rating Kepuasan Warga -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm space-y-2">
                    <span class="text-xs font-bold tracking-wider text-amber-500">Kepuasan Warga</span>
                    <div class="flex items-baseline gap-1">
                        <p class="text-3xl font-black text-amber-500">{{ $metrics['avg_rating'] }}</p>
                        <span class="text-xs font-bold text-slate-400">/ 5.0</span>
                    </div>
                    <div class="text-[11px] text-slate-400">
                        Dari {{ $metrics['total_review'] }} ulasan warga
                    </div>
                </div>
            </div>

            <!-- INDIKATOR KPI DINAS & DISTRIBUSI 30 KECAMATAN (PBI-36) -->
            <x-card class="p-5 sm:p-6 space-y-5" dusk="kpi-dinas-section">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">Indikator KPI Dinas</h2>
                            <span
                                id="kpiCakupanWilayah"
                                dusk="kpi-cakupan-wilayah"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200"
                            >
                                Cakupan: {{ $kpiData['distribusi_kecamatan']['total_kecamatan'] ?? 0 }} Kecamatan
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">
                            Ringkasan kinerja penanganan laporan kerusakan infrastruktur DSDABM Kota Bandung (Jumlah Masuk, Selesai, Persentase Penyelesaian, SLA, dan Distribusi Wilayah).
                        </p>
                    </div>

                    <!-- Filter Periode Tanggal KPI (PBI-36) -->
                    <form
                        id="kpiFilterForm"
                        method="GET"
                        action="{{ url()->current() }}"
                        dusk="form-filter-kpi"
                        class="flex flex-wrap items-end gap-2.5"
                    >
                        <div>
                            <label for="kpi_tanggal_mulai" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Tanggal Awal
                            </label>
                            <input
                                type="date"
                                name="kpi_tanggal_mulai"
                                id="kpi_tanggal_mulai"
                                dusk="kpi-tanggal-mulai"
                                value="{{ $kpiTanggalMulai ?? '' }}"
                                class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-2.5 bg-white text-slate-700"
                            >
                        </div>

                        <div>
                            <label for="kpi_tanggal_akhir" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Tanggal Akhir
                            </label>
                            <input
                                type="date"
                                name="kpi_tanggal_akhir"
                                id="kpi_tanggal_akhir"
                                dusk="kpi-tanggal-akhir"
                                value="{{ $kpiTanggalAkhir ?? '' }}"
                                class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-2.5 bg-white text-slate-700"
                            >
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="submit"
                                id="btnTerapkanKpi"
                                dusk="btn-terapkan-kpi"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#1F3A5F] text-white text-xs font-bold rounded-lg hover:bg-[#162a45] transition"
                            >
                                Terapkan
                            </button>
                            <button
                                type="button"
                                id="btnResetKpi"
                                dusk="btn-reset-kpi"
                                class="inline-flex items-center px-3 py-2 bg-slate-100 text-slate-600 text-xs font-semibold rounded-lg hover:bg-slate-200 transition"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Notifikasi Sistem KPI -->
                <div
                    id="kpiNotifikasi"
                    dusk="kpi-notifikasi"
                    class="{{ !empty($kpiDbError) || !empty($kpiError) ? '' : 'hidden' }} rounded-xl border px-4 py-3 text-xs font-semibold {{ !empty($kpiDbError) || !empty($kpiError) ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}"
                >
                    @if(!empty($kpiDbError))
                        {{ $kpiDbError }}
                    @elseif(!empty($kpiError))
                        {{ $kpiError }}
                    @endif
                </div>

                <!-- Kondisi Kosong KPI (Empty State) -->
                <div
                    id="kpiEmptyState"
                    dusk="kpi-empty-state"
                    class="{{ empty($kpiDbError) && empty($kpiError) && ($kpiData['is_empty'] ?? false) ? '' : 'hidden' }} rounded-xl border border-amber-200 bg-amber-50 px-4 py-5 text-center space-y-1"
                >
                    <p class="text-sm font-bold text-amber-800">Belum terdapat data laporan pada periode yang dipilih.</p>
                    <p class="text-xs text-amber-700">Silakan pilih rentang tanggal lain atau tekan Reset untuk menampilkan seluruh data KPI dinas.</p>
                </div>

                <!-- Kontainer Indikator KPI & Grafik Distribusi (Disembunyikan saat kosong atau error agar tidak menampilkan angka di luar periode) -->
                <div
                    id="kpiContentWrapper"
                    class="space-y-5 {{ !empty($kpiDbError) || !empty($kpiError) || ($kpiData['is_empty'] ?? false) ? 'hidden' : '' }}"
                >
                    <!-- 4 Kartu Indikator KPI Dinas -->
                    <div id="kpiCardsContainer" dusk="kpi-cards-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- 1. Jumlah Laporan Masuk -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Jumlah Laporan Masuk</span>
                            <p id="kpiJumlahMasuk" dusk="kpi-laporan-masuk" class="text-3xl font-black text-[#1F3A5F]">
                                {{ $kpiData['jumlah_masuk'] ?? 0 }}
                            </p>
                            <p class="text-[11px] text-slate-400">Total aduan pada periode terpilih</p>
                        </div>

                        <!-- 2. Jumlah Laporan Selesai -->
                        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-4 space-y-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Jumlah Laporan Selesai</span>
                            <p id="kpiJumlahSelesai" dusk="kpi-laporan-selesai" class="text-3xl font-black text-emerald-600">
                                {{ $kpiData['jumlah_selesai'] ?? 0 }}
                            </p>
                            <p class="text-[11px] text-slate-400">Laporan berstatus Selesai</p>
                        </div>

                        <!-- 3. Persentase Penyelesaian -->
                        <div class="rounded-xl border border-teal-200/80 bg-teal-50/40 p-4 space-y-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E7C86]">Persentase Penyelesaian</span>
                            <p id="kpiPersentasePenyelesaian" dusk="kpi-persentase-penyelesaian" class="text-3xl font-black text-[#0E7C86]">
                                {{ $kpiData['persentase_penyelesaian_label'] ?? '-' }}
                            </p>
                            <p id="kpiPersentaseSubtext" class="text-[11px] text-slate-400">
                                {{ $kpiData['jumlah_selesai'] ?? 0 }} selesai dari {{ $kpiData['jumlah_masuk'] ?? 0 }} total laporan
                            </p>
                        </div>

                        <!-- 4. Indikator Pemenuhan SLA (Ketentuan SLA belum ditetapkan -> tanpa angka) -->
                        <div class="rounded-xl border border-amber-200/80 bg-amber-50/50 p-4 space-y-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pemenuhan SLA</span>
                            <p id="kpiPemenuhanSla" dusk="kpi-pemenuhan-sla" class="text-sm font-extrabold text-amber-800 pt-1">
                                {{ $kpiData['sla_pesan'] ?? 'Ketentuan SLA belum ditetapkan.' }}
                            </p>
                            <p class="text-[11px] text-amber-700/80">Menunggu kesepakatan batas waktu &amp; timestamp pengukuran SLA.</p>
                        </div>
                    </div>

                    <!-- Ringkasan Statistik Status -->
                    <div id="kpiRingkasanStatistik" dusk="kpi-ringkasan-statistik" class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-3 text-xs text-slate-600">
                        <span class="font-bold text-slate-800 mr-1">Ringkasan Statistik:</span>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200">
                            Menunggu Verifikasi: <strong id="kpiStatMenunggu">{{ $kpiData['jumlah_menunggu'] ?? 0 }}</strong>
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200">
                            Diproses: <strong id="kpiStatDiproses">{{ $kpiData['jumlah_diproses'] ?? 0 }}</strong>
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200">
                            Selesai: <strong id="kpiStatSelesai">{{ $kpiData['jumlah_selesai'] ?? 0 }}</strong>
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200">
                            Ditolak: <strong id="kpiStatDitolak">{{ $kpiData['jumlah_ditolak'] ?? 0 }}</strong>
                        </span>
                    </div>

                    <!-- Grafik Distribusi Aduan berdasarkan 30 Kecamatan -->
                    <div class="space-y-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Grafik Distribusi Aduan per Kecamatan</h3>
                            <p class="text-xs text-slate-400">Persebaran jumlah laporan kerusakan infrastruktur pada seluruh wilayah kecamatan Kota Bandung.</p>
                        </div>
                        <div class="h-72 sm:h-80 relative">
                            <canvas
                                id="kpiDistribusiKecamatanChart"
                                dusk="canvas-kpi-distribusi-kecamatan"
                                data-total="{{ $kpiData['distribusi_kecamatan']['total_distribusi'] ?? 0 }}"
                            ></canvas>
                        </div>
                        <div id="kpiDistribusiRincian" dusk="kpi-distribusi-rincian" class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                            @foreach(($kpiData['distribusi_kecamatan']['items'] ?? []) as $dist)
                                <span
                                    class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] {{ $dist['jumlah_aduan'] > 0 ? 'bg-teal-50/70 border-teal-200 text-slate-800 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-400' }}"
                                    data-kecamatan="{{ $dist['nama_kecamatan'] }}"
                                    data-jumlah="{{ $dist['jumlah_aduan'] }}"
                                >
                                    <span>{{ $dist['nama_kecamatan'] }}:</span>
                                    <strong>{{ $dist['jumlah_aduan'] }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </x-card>

            <!-- GRAFIK VISUALISASI DATA (CHART.JS) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Grafik 1 (PBI-34): Grafik Tren Laporan per Periode (Full Width) -->
                <x-card class="lg:col-span-2 p-5 sm:p-6 space-y-4" dusk="grafik-tren-section">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">Grafik Tren Laporan per Periode</h2>
                                <span
                                    id="trenPeriodeBadge"
                                    dusk="tren-periode-label"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200"
                                >
                                    Periode: {{ $trendData['periode_label'] ?? 'Bulanan' }}
                                </span>
                                <span
                                    id="trenTotalAduan"
                                    dusk="tren-total-aduan"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                                >
                                    Total Aduan: {{ $trendData['total_laporan'] ?? 0 }} Laporan
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">
                                Perkembangan jumlah laporan kerusakan infrastruktur berdasarkan waktu pembuatan laporan (Harian, Mingguan, Bulanan, Tahunan).
                            </p>
                        </div>

                        <!-- Filter Jenis Periode & Rentang Tanggal (PBI-34) -->
                        <form
                            id="trendFilterForm"
                            method="GET"
                            action="{{ url()->current() }}"
                            dusk="form-filter-tren"
                            class="flex flex-wrap items-end gap-2.5"
                        >
                            @if(!empty($days))
                                <input type="hidden" name="days" value="{{ $days }}">
                            @endif

                            <div>
                                <label for="filter_periode_tren" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                    Jenis Periode
                                </label>
                                <select
                                    name="periode"
                                    id="filter_periode_tren"
                                    dusk="filter-jenis-periode"
                                    class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-3 bg-slate-50 font-semibold text-slate-700"
                                >
                                    <option value="harian" {{ ($trendPeriode ?? 'bulanan') === 'harian' ? 'selected' : '' }}>Harian</option>
                                    <option value="mingguan" {{ ($trendPeriode ?? 'bulanan') === 'mingguan' ? 'selected' : '' }}>Mingguan</option>
                                    <option value="bulanan" {{ ($trendPeriode ?? 'bulanan') === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                                    <option value="tahunan" {{ ($trendPeriode ?? 'bulanan') === 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                                </select>
                            </div>

                            <div>
                                <label for="tren_tanggal_mulai" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                    Tanggal Awal
                                </label>
                                <input
                                    type="date"
                                    name="tanggal_mulai"
                                    id="tren_tanggal_mulai"
                                    dusk="filter-tanggal-mulai"
                                    value="{{ $trendTanggalMulai ?? '' }}"
                                    class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-2.5 bg-white text-slate-700"
                                >
                            </div>

                            <div>
                                <label for="tren_tanggal_akhir" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                    Tanggal Akhir
                                </label>
                                <input
                                    type="date"
                                    name="tanggal_akhir"
                                    id="tren_tanggal_akhir"
                                    dusk="filter-tanggal-akhir"
                                    value="{{ $trendTanggalAkhir ?? '' }}"
                                    class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-2.5 bg-white text-slate-700"
                                >
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button
                                    type="submit"
                                    id="btnTerapkanTren"
                                    dusk="btn-terapkan-tren"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#1F3A5F] text-white text-xs font-bold rounded-lg hover:bg-[#162a45] transition"
                                >
                                    Terapkan
                                </button>
                                <button
                                    type="button"
                                    id="btnResetTren"
                                    dusk="btn-reset-tren"
                                    class="inline-flex items-center px-3 py-2 bg-slate-100 text-slate-600 text-xs font-semibold rounded-lg hover:bg-slate-200 transition"
                                >
                                    Reset
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Notifikasi Sistem (Error DB / Validasi Tanggal / Info Status) -->
                    <div
                        id="trenNotifikasi"
                        dusk="tren-notifikasi"
                        class="{{ !empty($trendDbError) || !empty($trendError) ? '' : 'hidden' }} rounded-xl border px-4 py-3 text-xs font-semibold {{ !empty($trendDbError) || !empty($trendError) ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}"
                    >
                        @if(!empty($trendDbError))
                            {{ $trendDbError }}
                        @elseif(!empty($trendError))
                            {{ $trendError }}
                        @endif
                    </div>

                    <!-- Pesan Kondisi Kosong (Empty State) -->
                    <div
                        id="trenEmptyState"
                        dusk="tren-empty-state"
                        class="{{ empty($trendDbError) && empty($trendError) && ($trendData['is_empty'] ?? false) ? '' : 'hidden' }} rounded-xl border border-amber-200 bg-amber-50 px-4 py-5 text-center space-y-1"
                    >
                        <p class="text-sm font-bold text-amber-800">Belum terdapat data laporan pada periode yang dipilih.</p>
                        <p class="text-xs text-amber-700">Silakan pilih jenis periode atau rentang tanggal lain untuk melihat tren aduan kerusakan infrastruktur.</p>
                    </div>

                    <!-- Canvas Grafik Tren -->
                    <div id="trenChartWrapper" class="h-72 sm:h-80 relative {{ !empty($trendDbError) || !empty($trendError) || ($trendData['is_empty'] ?? false) ? 'opacity-40' : '' }}">
                        <canvas
                            id="monthlyTrendChart"
                            dusk="canvas-grafik-tren"
                            data-periode="{{ $trendData['periode'] ?? 'bulanan' }}"
                            data-total="{{ $trendData['total_laporan'] ?? 0 }}"
                            data-labels='@json($trendData["labels"] ?? [])'
                            data-masuk='@json($trendData["masuk"] ?? [])'
                        ></canvas>
                    </div>

                    <!-- Ringkasan Rincian Data per Periode -->
                    <div id="trenRincianPeriode" dusk="tren-rincian-periode" class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                        @forelse(($trendData['items'] ?? []) as $item)
                            <div class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1 text-[11px] text-slate-700">
                                <span class="font-semibold text-slate-800">{{ $item['label'] }}:</span>
                                <span class="font-extrabold text-[#1F3A5F]">{{ $item['jumlah'] }} laporan</span>
                            </div>
                        @empty
                            <span class="text-[11px] text-slate-400">Tidak ada rincian periode untuk ditampilkan.</span>
                        @endforelse
                    </div>
                </x-card>

                <!-- Grafik 2: Distribusi Kerusakan per Kategori (Doughnut Chart) -->
                <x-card class="p-5 sm:p-6 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Distribusi Kategori Fasilitas</h2>
                            <p class="text-xs text-slate-400">Proporsi kerusakan berdasarkan jenis infrastruktur</p>
                        </div>
                    </div>
                    <div class="h-64 sm:h-72 relative flex items-center justify-center">
                        <canvas id="categoryDistributionChart"></canvas>
                    </div>
                </x-card>

                <!-- Grafik 3: Beban Laporan Terbanyak per Kecamatan (Bar Chart) -->
                <x-card class="p-5 sm:p-6 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Kecamatan Beban Tertinggi</h2>
                            <p class="text-xs text-slate-400">Sebaran wilayah dengan laporan kerusakan terbanyak</p>
                        </div>
                    </div>
                    <div class="h-64 sm:h-72 relative">
                        <canvas id="topKecamatanChart"></canvas>
                    </div>
                </x-card>

                <!-- Grafik 4: Sebaran Rating Kepuasan Bintang (Bar Chart) -->
                <x-card class="p-5 sm:p-6 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Sebaran Indeks Kepuasan Warga</h2>
                            <p class="text-xs text-slate-400">Frekuensi penilaian bintang 1 hingga 5 dari warga</p>
                        </div>
                    </div>
                    <div class="h-64 sm:h-72 relative">
                        <canvas id="ratingDistributionChart"></canvas>
                    </div>
                </x-card>
            </div>

            <!-- TABEL RANKING KECAMATAN (PBI-35) -->
            <x-card class="p-5 sm:p-6 space-y-4" dusk="ranking-kecamatan-section">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">Tabel Ranking Kecamatan</h2>
                            <span
                                id="rankingTotalKecamatan"
                                dusk="ranking-total-kecamatan"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200"
                            >
                                Cakupan: {{ $rankingData['total_kecamatan'] ?? 0 }} Kecamatan
                            </span>
                            <span
                                id="rankingTotalAduan"
                                dusk="ranking-total-aduan"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                            >
                                Total Aduan: {{ $rankingData['total_laporan'] ?? 0 }} Laporan
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">
                            Peringkat kecamatan Kota Bandung berdasarkan jumlah laporan kerusakan infrastruktur dari tertinggi hingga terendah.
                        </p>
                    </div>

                    <!-- Filter Periode Tanggal Ranking (PBI-35) -->
                    <form
                        id="rankingFilterForm"
                        method="GET"
                        action="{{ url()->current() }}"
                        dusk="form-filter-ranking"
                        class="flex flex-wrap items-end gap-2.5"
                    >
                        <div>
                            <label for="ranking_tanggal_mulai" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Tanggal Awal
                            </label>
                            <input
                                type="date"
                                name="ranking_tanggal_mulai"
                                id="ranking_tanggal_mulai"
                                dusk="ranking-tanggal-mulai"
                                value="{{ $rankingTanggalMulai ?? '' }}"
                                class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-2.5 bg-white text-slate-700"
                            >
                        </div>

                        <div>
                            <label for="ranking_tanggal_akhir" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Tanggal Akhir
                            </label>
                            <input
                                type="date"
                                name="ranking_tanggal_akhir"
                                id="ranking_tanggal_akhir"
                                dusk="ranking-tanggal-akhir"
                                value="{{ $rankingTanggalAkhir ?? '' }}"
                                class="text-xs rounded-lg border-slate-300 focus:ring-2 focus:ring-[#0E7C86] py-2 px-2.5 bg-white text-slate-700"
                            >
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="submit"
                                id="btnTerapkanRanking"
                                dusk="btn-terapkan-ranking"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#1F3A5F] text-white text-xs font-bold rounded-lg hover:bg-[#162a45] transition"
                            >
                                Terapkan
                            </button>
                            <button
                                type="button"
                                id="btnResetRanking"
                                dusk="btn-reset-ranking"
                                class="inline-flex items-center px-3 py-2 bg-slate-100 text-slate-600 text-xs font-semibold rounded-lg hover:bg-slate-200 transition"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Notifikasi Sistem Ranking (Error DB / Validasi Tanggal / Info Status) -->
                <div
                    id="rankingNotifikasi"
                    dusk="ranking-notifikasi"
                    class="{{ !empty($rankingDbError) || !empty($rankingError) ? '' : 'hidden' }} rounded-xl border px-4 py-3 text-xs font-semibold {{ !empty($rankingDbError) || !empty($rankingError) ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}"
                >
                    @if(!empty($rankingDbError))
                        {{ $rankingDbError }}
                    @elseif(!empty($rankingError))
                        {{ $rankingError }}
                    @endif
                </div>

                <!-- Pesan Kondisi Kosong Ranking (Empty State) -->
                <div
                    id="rankingEmptyState"
                    dusk="ranking-empty-state"
                    class="{{ empty($rankingDbError) && empty($rankingError) && ($rankingData['is_empty'] ?? false) ? '' : 'hidden' }} rounded-xl border border-amber-200 bg-amber-50 px-4 py-5 text-center space-y-1"
                >
                    <p class="text-sm font-bold text-amber-800">Belum terdapat data laporan untuk menghasilkan ranking kecamatan pada periode yang dipilih.</p>
                    <p class="text-xs text-amber-700">Silakan pilih rentang tanggal lain atau tekan Reset untuk melihat ranking dari seluruh data laporan.</p>
                </div>

                <!-- Tabel Ranking Kecamatan -->
                <div
                    id="rankingTableWrapper"
                    class="overflow-x-auto {{ !empty($rankingDbError) || !empty($rankingError) || ($rankingData['is_empty'] ?? false) ? 'hidden' : '' }}"
                >
                    <table id="tabelRankingKecamatan" dusk="tabel-ranking-kecamatan" class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 font-bold w-24 text-center">Ranking</th>
                                <th class="py-3 px-4 font-bold">Nama Kecamatan</th>
                                <th class="py-3 px-4 font-bold text-center w-36">Jumlah Aduan</th>
                            </tr>
                        </thead>
                        <tbody id="rankingTableBody" dusk="ranking-table-body" class="divide-y divide-slate-100 text-slate-700">
                            @foreach(($rankingData['items'] ?? []) as $item)
                                <tr
                                    class="hover:bg-slate-50/80 transition"
                                    data-ranking="{{ $item['ranking'] }}"
                                    data-kecamatan="{{ $item['nama_kecamatan'] }}"
                                    data-jumlah="{{ $item['jumlah_aduan'] }}"
                                >
                                    <td class="py-2.5 px-4 text-center font-extrabold text-[#1F3A5F]">{{ $item['ranking'] }}</td>
                                    <td class="py-2.5 px-4 font-bold text-slate-900">{{ $item['nama_kecamatan'] }}</td>
                                    <td class="py-2.5 px-4 text-center font-extrabold {{ $item['jumlah_aduan'] > 0 ? 'text-[#0E7C86]' : 'text-slate-400' }}">
                                        {{ $item['jumlah_aduan'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <!-- TABEL ANALITIK PERFORMA WILAYAH KECAMATAN -->
            <x-card class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Matriks Kinerja per Wilayah Kecamatan</h2>
                        <p class="text-xs text-slate-400">Rincian beban kerja dan tingkat penyelesaian kerusakan per wilayah</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 font-bold">Kecamatan</th>
                                <th class="py-3 px-4 font-bold text-center">Total Masalah</th>
                                <th class="py-3 px-4 font-bold text-center">Menunggu</th>
                                <th class="py-3 px-4 font-bold text-center">Pengerjaan</th>
                                <th class="py-3 px-4 font-bold text-center">Tuntas</th>
                                <th class="py-3 px-4 font-bold text-center">% Penyelesaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($kecamatanSummary as $kec)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-4 font-bold text-slate-900">{{ $kec->nama_kecamatan }}</td>
                                    <td class="py-3 px-4 text-center font-extrabold text-[#1F3A5F]">{{ $kec->laporan_count }}</td>
                                    <td class="py-3 px-4 text-center text-slate-500">{{ $kec->menunggu_count }}</td>
                                    <td class="py-3 px-4 text-center text-amber-600 font-semibold">{{ $kec->diproses_count }}</td>
                                    <td class="py-3 px-4 text-center text-emerald-600 font-bold">{{ $kec->selesai_count }}</td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <div class="w-16 bg-slate-100 rounded-full h-2 overflow-hidden">
                                                <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $kec->persentase_selesai }}%"></div>
                                            </div>
                                            <span class="font-extrabold text-slate-800">{{ $kec->persentase_selesai }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-6 text-slate-400">Belum ada data wilayah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <!-- DAFTAR LAPORAN TERKINI MEMERLUKAN TINDAK LANJUT -->
            <x-card class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Aktivitas Laporan Terkini</h2>
                        <p class="text-xs text-slate-400">Laporan terbaru yang masuk ke dalam sistem</p>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.verifikasi.index') }}" class="text-xs font-bold text-[#0E7C86] hover:underline">
                            Buka Antrean Verifikasi &rarr;
                        </a>
                    @endif
                </div>

                @if($recentReports->isEmpty())
                    <x-empty-state
                        title="Belum Ada Laporan Aktif"
                        description="Seluruh laporan saat ini telah terselesaikan atau belum ada laporan baru yang masuk ke antrean."
                    />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3 font-bold">Tiket &amp; Tanggal</th>
                                    <th class="py-2.5 px-3 font-bold">Judul &amp; Kategori</th>
                                    <th class="py-2.5 px-3 font-bold">Wilayah</th>
                                    <th class="py-2.5 px-3 font-bold">Status</th>
                                    <th class="py-2.5 px-3 font-bold">Prioritas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($recentReports as $rep)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2.5 px-3">
                                            <span class="font-mono font-bold text-[#1F3A5F] block">{{ $rep->nomor_tiket }}</span>
                                            <span class="text-[11px] text-slate-400">{{ $rep->created_at->format('d/m/Y H:i') }}</span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-bold text-slate-800 block">{{ $rep->judul }}</span>
                                            <span class="text-[11px] text-slate-500">{{ $rep->kategori->nama_kategori ?? '-' }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600">
                                            Kec. {{ $rep->kelurahan->kecamatan->nama_kecamatan ?? '-' }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <x-badge-status :status="$rep->status" />
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ $rep->prioritas === 'tinggi' ? 'bg-rose-100 text-rose-700' : ($rep->prioritas === 'sedang' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                                                {{ ucfirst($rep->prioritas) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        @push('scripts')
            <!-- Chart.js CDN -->
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    // Chart 1 (PBI-34): Grafik Tren Laporan per Periode (Line Chart Dinamis)
                    let trendData = @js($trendData);
                    const ctxTrend = document.getElementById('monthlyTrendChart');
                    let trendChart = null;

                    if (ctxTrend && typeof Chart !== 'undefined') {
                        trendChart = new Chart(ctxTrend, {
                            type: 'line',
                            data: {
                                labels: trendData.labels || [],
                                datasets: [
                                    {
                                        label: 'Jumlah Laporan Masuk',
                                        data: trendData.masuk || [],
                                        borderColor: '#1F3A5F',
                                        backgroundColor: 'rgba(31, 58, 95, 0.12)',
                                        fill: true,
                                        tension: 0.3,
                                        borderWidth: 2.5,
                                        pointRadius: 4,
                                        pointHoverRadius: 6,
                                    },
                                    {
                                        label: 'Laporan Selesai',
                                        data: trendData.selesai || [],
                                        borderColor: '#10B981',
                                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                        fill: true,
                                        tension: 0.3,
                                        borderWidth: 2,
                                        pointRadius: 3,
                                        pointHoverRadius: 5,
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    mode: 'index',
                                    intersect: false,
                                },
                                plugins: {
                                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } },
                                    tooltip: {
                                        enabled: true,
                                        callbacks: {
                                            label: function (context) {
                                                return `${context.dataset.label}: ${context.parsed.y} laporan`;
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        title: {
                                            display: true,
                                            text: `Waktu (${trendData.periode_label || 'Bulanan'})`,
                                            font: { size: 11, weight: 'bold' }
                                        }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        title: {
                                            display: true,
                                            text: 'Jumlah Laporan',
                                            font: { size: 11, weight: 'bold' }
                                        },
                                        ticks: { precision: 0 }
                                    }
                                }
                            }
                        });
                    }

                    // Handler AJAX Pembaruan Grafik Tren Tanpa Reload Halaman (PBI-34)
                    const trendForm = document.getElementById('trendFilterForm');
                    const periodeSelect = document.getElementById('filter_periode_tren');
                    const tglMulaiInput = document.getElementById('tren_tanggal_mulai');
                    const tglAkhirInput = document.getElementById('tren_tanggal_akhir');
                    const btnResetTren = document.getElementById('btnResetTren');
                    const badgePeriode = document.getElementById('trenPeriodeBadge');
                    const badgeTotal = document.getElementById('trenTotalAduan');
                    const notifBox = document.getElementById('trenNotifikasi');
                    const emptyBox = document.getElementById('trenEmptyState');
                    const chartWrapper = document.getElementById('trenChartWrapper');
                    const rincianBox = document.getElementById('trenRincianPeriode');

                    function showTrendNotification(message, type) {
                        if (!notifBox) return;
                        notifBox.textContent = message;
                        notifBox.classList.remove('hidden', 'bg-rose-50', 'border-rose-200', 'text-rose-700', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                        if (type === 'error') {
                            notifBox.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-700');
                        } else {
                            notifBox.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                        }
                    }

                    function hideTrendNotification() {
                        if (!notifBox) return;
                        notifBox.classList.add('hidden');
                        notifBox.textContent = '';
                    }

                    function renderTrendRincian(items) {
                        if (!rincianBox) return;
                        rincianBox.innerHTML = '';
                        if (!items || items.length === 0) {
                            const span = document.createElement('span');
                            span.className = 'text-[11px] text-slate-400';
                            span.textContent = 'Tidak ada rincian periode untuk ditampilkan.';
                            rincianBox.appendChild(span);
                            return;
                        }
                        items.forEach(function (item) {
                            const chip = document.createElement('div');
                            chip.className = 'inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1 text-[11px] text-slate-700';

                            const labelEl = document.createElement('span');
                            labelEl.className = 'font-semibold text-slate-800';
                            labelEl.textContent = `${item.label}:`;

                            const countEl = document.createElement('span');
                            countEl.className = 'font-extrabold text-[#1F3A5F]';
                            countEl.textContent = `${item.jumlah} laporan`;

                            chip.appendChild(labelEl);
                            chip.appendChild(countEl);
                            rincianBox.appendChild(chip);
                        });
                    }

                    async function fetchAndUpdateTrend() {
                        const params = new URLSearchParams();
                        if (periodeSelect && periodeSelect.value) {
                            params.set('periode', periodeSelect.value);
                        }
                        if (tglMulaiInput && tglMulaiInput.value) {
                            params.set('tanggal_mulai', tglMulaiInput.value);
                        }
                        if (tglAkhirInput && tglAkhirInput.value) {
                            params.set('tanggal_akhir', tglAkhirInput.value);
                        }

                        // Teruskan flag simulasi error bila ada pada URL (untuk pengujian TC04-12)
                        const currentParams = new URLSearchParams(window.location.search);
                        if (currentParams.get('simulate_db_error')) {
                            params.set('simulate_db_error', currentParams.get('simulate_db_error'));
                        }

                        const endpoint = `{{ route('dashboard.grafik-tren') }}?${params.toString()}`;

                        try {
                            const response = await fetch(endpoint, {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                }
                            });

                            const payload = await response.json();

                            if (!response.ok || !payload.success) {
                                showTrendNotification(payload.message || 'Gagal memuat data grafik tren.', 'error');
                                if (emptyBox) emptyBox.classList.add('hidden');
                                if (chartWrapper) chartWrapper.classList.add('opacity-40');
                                return;
                            }

                            const data = payload.data;
                            trendData = data;

                            if (badgePeriode) badgePeriode.textContent = `Periode: ${data.periode_label}`;
                            if (badgeTotal) badgeTotal.textContent = `Total Aduan: ${data.total_laporan} Laporan`;

                            if (ctxTrend) {
                                ctxTrend.dataset.periode = data.periode;
                                ctxTrend.dataset.total = String(data.total_laporan);
                                ctxTrend.dataset.labels = JSON.stringify(data.labels || []);
                                ctxTrend.dataset.masuk = JSON.stringify(data.masuk || []);
                            }

                            if (trendChart) {
                                trendChart.data.labels = data.labels || [];
                                trendChart.data.datasets[0].data = data.masuk || [];
                                trendChart.data.datasets[1].data = data.selesai || [];
                                trendChart.options.scales.x.title.text = `Waktu (${data.periode_label})`;
                                trendChart.update();
                            }

                            renderTrendRincian(data.items || []);

                            if (data.is_empty) {
                                hideTrendNotification();
                                if (emptyBox) emptyBox.classList.remove('hidden');
                                if (chartWrapper) chartWrapper.classList.add('opacity-40');
                            } else {
                                if (emptyBox) emptyBox.classList.add('hidden');
                                if (chartWrapper) chartWrapper.classList.remove('opacity-40');
                                showTrendNotification(payload.message || `Grafik tren periode ${data.periode_label} berhasil dimuat.`, 'success');
                            }

                            // Sinkronkan URL tanpa reload halaman
                            const nextUrl = new URL(window.location.href);
                            nextUrl.searchParams.set('periode', data.periode);
                            if (data.tanggal_mulai) {
                                nextUrl.searchParams.set('tanggal_mulai', data.tanggal_mulai);
                            } else {
                                nextUrl.searchParams.delete('tanggal_mulai');
                            }
                            if (data.tanggal_akhir) {
                                nextUrl.searchParams.set('tanggal_akhir', data.tanggal_akhir);
                            } else {
                                nextUrl.searchParams.delete('tanggal_akhir');
                            }
                            window.history.replaceState({}, '', nextUrl.toString());
                        } catch (err) {
                            showTrendNotification('Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.', 'error');
                        }
                    }

                    if (trendForm) {
                        trendForm.addEventListener('submit', function (e) {
                            e.preventDefault();
                            fetchAndUpdateTrend();
                        });
                    }

                    if (periodeSelect) {
                        periodeSelect.addEventListener('change', function () {
                            fetchAndUpdateTrend();
                        });
                    }

                    if (btnResetTren) {
                        btnResetTren.addEventListener('click', function () {
                            if (periodeSelect) periodeSelect.value = 'bulanan';
                            if (tglMulaiInput) tglMulaiInput.value = '';
                            if (tglAkhirInput) tglAkhirInput.value = '';
                            fetchAndUpdateTrend();
                        });
                    }

                    // Handler AJAX Pembaruan Tabel Ranking Kecamatan Tanpa Reload Halaman (PBI-35)
                    const rankingForm = document.getElementById('rankingFilterForm');
                    const rankingMulaiInput = document.getElementById('ranking_tanggal_mulai');
                    const rankingAkhirInput = document.getElementById('ranking_tanggal_akhir');
                    const btnResetRanking = document.getElementById('btnResetRanking');
                    const rankingTotalKecamatan = document.getElementById('rankingTotalKecamatan');
                    const rankingTotalAduan = document.getElementById('rankingTotalAduan');
                    const rankingNotifBox = document.getElementById('rankingNotifikasi');
                    const rankingEmptyBox = document.getElementById('rankingEmptyState');
                    const rankingTableWrapper = document.getElementById('rankingTableWrapper');
                    const rankingTableBody = document.getElementById('rankingTableBody');

                    function showRankingNotification(message, type) {
                        if (!rankingNotifBox) return;
                        rankingNotifBox.textContent = message;
                        rankingNotifBox.classList.remove('hidden', 'bg-rose-50', 'border-rose-200', 'text-rose-700', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                        if (type === 'error') {
                            rankingNotifBox.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-700');
                        } else {
                            rankingNotifBox.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                        }
                    }

                    function hideRankingNotification() {
                        if (!rankingNotifBox) return;
                        rankingNotifBox.classList.add('hidden');
                        rankingNotifBox.textContent = '';
                    }

                    function renderRankingRows(items) {
                        if (!rankingTableBody) return;
                        rankingTableBody.innerHTML = '';
                        items.forEach(function (item) {
                            const tr = document.createElement('tr');
                            tr.className = 'hover:bg-slate-50/80 transition';
                            tr.dataset.ranking = String(item.ranking);
                            tr.dataset.kecamatan = item.nama_kecamatan;
                            tr.dataset.jumlah = String(item.jumlah_aduan);

                            const tdRank = document.createElement('td');
                            tdRank.className = 'py-2.5 px-4 text-center font-extrabold text-[#1F3A5F]';
                            tdRank.textContent = String(item.ranking);

                            const tdNama = document.createElement('td');
                            tdNama.className = 'py-2.5 px-4 font-bold text-slate-900';
                            tdNama.textContent = item.nama_kecamatan;

                            const tdJumlah = document.createElement('td');
                            tdJumlah.className = `py-2.5 px-4 text-center font-extrabold ${item.jumlah_aduan > 0 ? 'text-[#0E7C86]' : 'text-slate-400'}`;
                            tdJumlah.textContent = String(item.jumlah_aduan);

                            tr.appendChild(tdRank);
                            tr.appendChild(tdNama);
                            tr.appendChild(tdJumlah);
                            rankingTableBody.appendChild(tr);
                        });
                    }

                    async function fetchAndUpdateRanking() {
                        const params = new URLSearchParams();
                        if (rankingMulaiInput && rankingMulaiInput.value) {
                            params.set('tanggal_mulai', rankingMulaiInput.value);
                        }
                        if (rankingAkhirInput && rankingAkhirInput.value) {
                            params.set('tanggal_akhir', rankingAkhirInput.value);
                        }

                        const currentParams = new URLSearchParams(window.location.search);
                        if (currentParams.get('simulate_ranking_db_error')) {
                            params.set('simulate_ranking_db_error', currentParams.get('simulate_ranking_db_error'));
                        } else if (currentParams.get('simulate_db_error')) {
                            params.set('simulate_db_error', currentParams.get('simulate_db_error'));
                        }

                        const endpoint = `{{ route('dashboard.ranking-kecamatan') }}?${params.toString()}`;

                        try {
                            const response = await fetch(endpoint, {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                }
                            });

                            const payload = await response.json();

                            if (!response.ok || !payload.success) {
                                showRankingNotification(payload.message || 'Gagal memuat data ranking kecamatan.', 'error');
                                if (rankingEmptyBox) rankingEmptyBox.classList.add('hidden');
                                if (rankingTableWrapper) rankingTableWrapper.classList.add('hidden');
                                return;
                            }

                            const data = payload.data;
                            if (rankingTotalKecamatan) rankingTotalKecamatan.textContent = `Cakupan: ${data.total_kecamatan} Kecamatan`;
                            if (rankingTotalAduan) rankingTotalAduan.textContent = `Total Aduan: ${data.total_laporan} Laporan`;

                            if (data.is_empty) {
                                hideRankingNotification();
                                if (rankingEmptyBox) rankingEmptyBox.classList.remove('hidden');
                                if (rankingTableWrapper) rankingTableWrapper.classList.add('hidden');
                                renderRankingRows([]);
                            } else {
                                if (rankingEmptyBox) rankingEmptyBox.classList.add('hidden');
                                if (rankingTableWrapper) rankingTableWrapper.classList.remove('hidden');
                                renderRankingRows(data.items || []);
                                showRankingNotification(payload.message || 'Tabel ranking kecamatan berhasil dimuat.', 'success');
                            }

                            const nextUrl = new URL(window.location.href);
                            if (data.tanggal_mulai) {
                                nextUrl.searchParams.set('ranking_tanggal_mulai', data.tanggal_mulai);
                            } else {
                                nextUrl.searchParams.delete('ranking_tanggal_mulai');
                            }
                            if (data.tanggal_akhir) {
                                nextUrl.searchParams.set('ranking_tanggal_akhir', data.tanggal_akhir);
                            } else {
                                nextUrl.searchParams.delete('ranking_tanggal_akhir');
                            }
                            window.history.replaceState({}, '', nextUrl.toString());
                        } catch (err) {
                            showRankingNotification('Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.', 'error');
                        }
                    }

                    if (rankingForm) {
                        rankingForm.addEventListener('submit', function (e) {
                            e.preventDefault();
                            fetchAndUpdateRanking();
                        });
                    }

                    if (btnResetRanking) {
                        btnResetRanking.addEventListener('click', function () {
                            if (rankingMulaiInput) rankingMulaiInput.value = '';
                            if (rankingAkhirInput) rankingAkhirInput.value = '';
                            fetchAndUpdateRanking();
                        });
                    }

                    // Chart & Handler AJAX Indikator KPI Dinas (PBI-36)
                    let kpiData = @js($kpiData);
                    const ctxKpiDistribusi = document.getElementById('kpiDistribusiKecamatanChart');
                    let kpiDistribusiChart = null;

                    if (ctxKpiDistribusi && typeof Chart !== 'undefined') {
                        kpiDistribusiChart = new Chart(ctxKpiDistribusi, {
                            type: 'bar',
                            data: {
                                labels: (kpiData.distribusi_kecamatan && kpiData.distribusi_kecamatan.labels) ? kpiData.distribusi_kecamatan.labels : [],
                                datasets: [{
                                    label: 'Jumlah Aduan',
                                    data: (kpiData.distribusi_kecamatan && kpiData.distribusi_kecamatan.data) ? kpiData.distribusi_kecamatan.data : [],
                                    backgroundColor: '#0E7C86',
                                    borderRadius: 4,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        enabled: true,
                                        callbacks: {
                                            label: function (context) {
                                                return `${context.label}: ${context.parsed.y} laporan`;
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        ticks: { autoSkip: false, maxRotation: 60, minRotation: 30, font: { size: 10 } }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0 },
                                        title: { display: true, text: 'Jumlah Aduan', font: { size: 11, weight: 'bold' } }
                                    }
                                }
                            }
                        });
                    }

                    const kpiForm = document.getElementById('kpiFilterForm');
                    const kpiMulaiInput = document.getElementById('kpi_tanggal_mulai');
                    const kpiAkhirInput = document.getElementById('kpi_tanggal_akhir');
                    const btnResetKpi = document.getElementById('btnResetKpi');
                    const kpiCakupanWilayah = document.getElementById('kpiCakupanWilayah');
                    const kpiNotifBox = document.getElementById('kpiNotifikasi');
                    const kpiEmptyBox = document.getElementById('kpiEmptyState');
                    const kpiContentWrapper = document.getElementById('kpiContentWrapper');
                    const kpiJumlahMasukEl = document.getElementById('kpiJumlahMasuk');
                    const kpiJumlahSelesaiEl = document.getElementById('kpiJumlahSelesai');
                    const kpiPersentaseEl = document.getElementById('kpiPersentasePenyelesaian');
                    const kpiPersentaseSubEl = document.getElementById('kpiPersentaseSubtext');
                    const kpiPemenuhanSlaEl = document.getElementById('kpiPemenuhanSla');
                    const kpiStatMenungguEl = document.getElementById('kpiStatMenunggu');
                    const kpiStatDiprosesEl = document.getElementById('kpiStatDiproses');
                    const kpiStatSelesaiEl = document.getElementById('kpiStatSelesai');
                    const kpiStatDitolakEl = document.getElementById('kpiStatDitolak');
                    const kpiDistribusiRincianEl = document.getElementById('kpiDistribusiRincian');

                    function showKpiNotification(message, type) {
                        if (!kpiNotifBox) return;
                        kpiNotifBox.textContent = message;
                        kpiNotifBox.classList.remove('hidden', 'bg-rose-50', 'border-rose-200', 'text-rose-700', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                        if (type === 'error') {
                            kpiNotifBox.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-700');
                        } else {
                            kpiNotifBox.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                        }
                    }

                    function hideKpiNotification() {
                        if (!kpiNotifBox) return;
                        kpiNotifBox.classList.add('hidden');
                        kpiNotifBox.textContent = '';
                    }

                    function renderKpiDistribusiRincian(items) {
                        if (!kpiDistribusiRincianEl) return;
                        kpiDistribusiRincianEl.innerHTML = '';
                        items.forEach(function (item) {
                            const span = document.createElement('span');
                            span.className = `inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] ${item.jumlah_aduan > 0 ? 'bg-teal-50/70 border-teal-200 text-slate-800 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-400'}`;
                            span.dataset.kecamatan = item.nama_kecamatan;
                            span.dataset.jumlah = String(item.jumlah_aduan);

                            const nameEl = document.createElement('span');
                            nameEl.textContent = `${item.nama_kecamatan}:`;
                            const countEl = document.createElement('strong');
                            countEl.textContent = String(item.jumlah_aduan);

                            span.appendChild(nameEl);
                            span.appendChild(countEl);
                            kpiDistribusiRincianEl.appendChild(span);
                        });
                    }

                    async function fetchAndUpdateKpi() {
                        const params = new URLSearchParams();
                        if (kpiMulaiInput && kpiMulaiInput.value) {
                            params.set('tanggal_mulai', kpiMulaiInput.value);
                        }
                        if (kpiAkhirInput && kpiAkhirInput.value) {
                            params.set('tanggal_akhir', kpiAkhirInput.value);
                        }

                        const currentParams = new URLSearchParams(window.location.search);
                        if (currentParams.get('simulate_kpi_db_error')) {
                            params.set('simulate_kpi_db_error', currentParams.get('simulate_kpi_db_error'));
                        } else if (currentParams.get('simulate_db_error')) {
                            params.set('simulate_db_error', currentParams.get('simulate_db_error'));
                        }

                        const endpoint = `{{ route('dashboard.kpi-dinas') }}?${params.toString()}`;

                        try {
                            const response = await fetch(endpoint, {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                }
                            });

                            const payload = await response.json();

                            if (!response.ok || !payload.success) {
                                showKpiNotification(payload.message || 'Gagal memuat data KPI dinas.', 'error');
                                if (kpiEmptyBox) kpiEmptyBox.classList.add('hidden');
                                if (kpiContentWrapper) kpiContentWrapper.classList.add('hidden');
                                return;
                            }

                            const data = payload.data;
                            kpiData = data;
                            const dist = data.distribusi_kecamatan || { total_kecamatan: 0, total_distribusi: 0, labels: [], data: [], items: [] };

                            if (kpiCakupanWilayah) kpiCakupanWilayah.textContent = `Cakupan: ${dist.total_kecamatan} Kecamatan`;

                            if (data.is_empty) {
                                hideKpiNotification();
                                if (kpiEmptyBox) kpiEmptyBox.classList.remove('hidden');
                                if (kpiContentWrapper) kpiContentWrapper.classList.add('hidden');
                                renderKpiDistribusiRincian([]);
                                if (kpiDistribusiChart) {
                                    kpiDistribusiChart.data.labels = [];
                                    kpiDistribusiChart.data.datasets[0].data = [];
                                    kpiDistribusiChart.update();
                                }
                            } else {
                                if (kpiEmptyBox) kpiEmptyBox.classList.add('hidden');
                                if (kpiContentWrapper) kpiContentWrapper.classList.remove('hidden');

                                if (kpiJumlahMasukEl) kpiJumlahMasukEl.textContent = String(data.jumlah_masuk);
                                if (kpiJumlahSelesaiEl) kpiJumlahSelesaiEl.textContent = String(data.jumlah_selesai);
                                if (kpiPersentaseEl) kpiPersentaseEl.textContent = data.persentase_penyelesaian_label;
                                if (kpiPersentaseSubEl) kpiPersentaseSubEl.textContent = `${data.jumlah_selesai} selesai dari ${data.jumlah_masuk} total laporan`;
                                if (kpiPemenuhanSlaEl) kpiPemenuhanSlaEl.textContent = data.sla_pesan || 'Ketentuan SLA belum ditetapkan.';
                                if (kpiStatMenungguEl) kpiStatMenungguEl.textContent = String(data.jumlah_menunggu);
                                if (kpiStatDiprosesEl) kpiStatDiprosesEl.textContent = String(data.jumlah_diproses);
                                if (kpiStatSelesaiEl) kpiStatSelesaiEl.textContent = String(data.jumlah_selesai);
                                if (kpiStatDitolakEl) kpiStatDitolakEl.textContent = String(data.jumlah_ditolak);
                                if (ctxKpiDistribusi) ctxKpiDistribusi.dataset.total = String(dist.total_distribusi);

                                renderKpiDistribusiRincian(dist.items || []);

                                if (kpiDistribusiChart) {
                                    kpiDistribusiChart.data.labels = dist.labels || [];
                                    kpiDistribusiChart.data.datasets[0].data = dist.data || [];
                                    kpiDistribusiChart.update();
                                }

                                showKpiNotification(payload.message || 'Data KPI dinas berhasil dimuat.', 'success');
                            }

                            const nextUrl = new URL(window.location.href);
                            if (data.tanggal_mulai) {
                                nextUrl.searchParams.set('kpi_tanggal_mulai', data.tanggal_mulai);
                            } else {
                                nextUrl.searchParams.delete('kpi_tanggal_mulai');
                            }
                            if (data.tanggal_akhir) {
                                nextUrl.searchParams.set('kpi_tanggal_akhir', data.tanggal_akhir);
                            } else {
                                nextUrl.searchParams.delete('kpi_tanggal_akhir');
                            }
                            window.history.replaceState({}, '', nextUrl.toString());
                        } catch (err) {
                            showKpiNotification('Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.', 'error');
                        }
                    }

                    if (kpiForm) {
                        kpiForm.addEventListener('submit', function (e) {
                            e.preventDefault();
                            fetchAndUpdateKpi();
                        });
                    }

                    if (btnResetKpi) {
                        btnResetKpi.addEventListener('click', function () {
                            if (kpiMulaiInput) kpiMulaiInput.value = '';
                            if (kpiAkhirInput) kpiAkhirInput.value = '';
                            fetchAndUpdateKpi();
                        });
                    }

                    if (typeof Chart === 'undefined') return;

                    // Chart 2: Category Distribution (Doughnut)
                    const catData = @js($categoryDistribution);
                    const ctxCat = document.getElementById('categoryDistributionChart');
                    if (ctxCat) {
                        new Chart(ctxCat, {
                            type: 'doughnut',
                            data: {
                                labels: catData.labels,
                                datasets: [{
                                    data: catData.data,
                                    backgroundColor: catData.colors,
                                    borderWidth: 2,
                                    borderColor: '#ffffff',
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                                },
                                cutout: '65%'
                            }
                        });
                    }

                    // Chart 3: Top Kecamatan (Bar)
                    const kecData = @js($topKecamatan);
                    const ctxKec = document.getElementById('topKecamatanChart');
                    if (ctxKec) {
                        new Chart(ctxKec, {
                            type: 'bar',
                            data: {
                                labels: kecData.labels,
                                datasets: [
                                    {
                                        label: 'Total Laporan',
                                        data: kecData.data,
                                        backgroundColor: '#0E7C86',
                                        borderRadius: 6,
                                    },
                                    {
                                        label: 'Tuntas',
                                        data: kecData.selesai,
                                        backgroundColor: '#10B981',
                                        borderRadius: 6,
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                                },
                                scales: {
                                    y: { beginAtZero: true, ticks: { precision: 0 } }
                                }
                            }
                        });
                    }

                    // Chart 4: Rating Distribution (Bar)
                    const ratingData = @js($ratingDistribution);
                    const ctxRating = document.getElementById('ratingDistributionChart');
                    if (ctxRating) {
                        new Chart(ctxRating, {
                            type: 'bar',
                            data: {
                                labels: ratingData.labels,
                                datasets: [{
                                    label: 'Jumlah Ulasan',
                                    data: ratingData.data,
                                    backgroundColor: ['#ef4444', '#f97316', '#f59e0b', '#3b82f6', '#10b981'],
                                    borderRadius: 6,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false }
                                },
                                scales: {
                                    y: { beginAtZero: true, ticks: { precision: 0 } }
                                }
                            }
                        });
                    }
                });
            </script>
        @endpush
    </x-admin-layout>
@endif

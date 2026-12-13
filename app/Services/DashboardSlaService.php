<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardSlaService
{
    /**
     * Ambil seluruh metrik ringkasan SLA dan performa eksekutif.
     *
     * @return array<string, mixed>
     */
    public function getExecutiveMetrics(?int $days = null): array
    {
        $laporanQuery = LaporanKerusakan::query();

        if ($days !== null && $days > 0) {
            $laporanQuery->where('created_at', '>=', now()->subDays($days));
        }

        $total = (clone $laporanQuery)->count();
        $menunggu = (clone $laporanQuery)->where('status', 'menunggu_verifikasi')->count();
        $diproses = (clone $laporanQuery)->where('status', 'diproses')->count();
        $selesai = (clone $laporanQuery)->where('status', 'selesai')->count();
        $ditolak = (clone $laporanQuery)->where('status', 'ditolak')->count();

        $persentaseSelesai = $total > 0 ? round(($selesai / $total) * 100, 1) : 0;

        // 1. Rata-rata Waktu Verifikasi (Mean Time to Verify dalam Jam)
        // Dihitung dari created_at laporan sampai ada riwayat_status diproses atau ditolak
        $waktuVerifikasiSub = DB::table('riwayat_status')
            ->select('laporan_id', DB::raw('MIN(created_at) as verified_at'))
            ->whereIn('status', ['diproses', 'ditolak'])
            ->groupBy('laporan_id');

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            $diffHourSql = 'EXTRACT(EPOCH FROM (rv.verified_at - l.created_at)) / 3600';
            $diffHariSql = 'EXTRACT(EPOCH FROM (selesai_at - created_at)) / 86400';
            $dateCheckSql = 'CAST(selesai_at AS DATE) <= tenggat_waktu';
        } elseif ($driver === 'sqlite') {
            $diffHourSql = '(strftime(\'%s\', rv.verified_at) - strftime(\'%s\', l.created_at)) / 3600';
            $diffHariSql = '(strftime(\'%s\', selesai_at) - strftime(\'%s\', created_at)) / 86400';
            $dateCheckSql = 'date(selesai_at) <= tenggat_waktu';
        } else {
            $diffHourSql = 'TIMESTAMPDIFF(HOUR, l.created_at, rv.verified_at)';
            $diffHariSql = 'TIMESTAMPDIFF(HOUR, created_at, selesai_at) / 24';
            $dateCheckSql = 'DATE(selesai_at) <= tenggat_waktu';
        }

        $avgVerifikasiJam = DB::table('laporan_kerusakan as l')
            ->joinSub($waktuVerifikasiSub, 'rv', function ($join) {
                $join->on('l.id', '=', 'rv.laporan_id');
            })
            ->when($days !== null && $days > 0, function ($q) use ($days) {
                $q->where('l.created_at', '>=', now()->subDays($days));
            })
            ->selectRaw("AVG({$diffHourSql}) as avg_jam")
            ->value('avg_jam');

        $avgVerifikasiJam = $avgVerifikasiJam !== null ? round((float) $avgVerifikasiJam, 1) : 0;

        // 2. Rata-rata Durasi Penyelesaian Fisik (Mean Time to Resolve dalam Hari)
        // Dihitung dari laporan dibuat sampai selesai_at
        $avgPenyelesaianHari = (clone $laporanQuery)
            ->where('status', 'selesai')
            ->whereNotNull('selesai_at')
            ->selectRaw("AVG({$diffHariSql}) as avg_hari")
            ->value('avg_hari');

        $avgPenyelesaianHari = $avgPenyelesaianHari !== null ? round((float) $avgPenyelesaianHari, 1) : 0;

        // 3. Kepatuhan Tenggat Waktu SLA (% On-Time Completion)
        // Disposisi selesai sebelum atau tepat pada tenggat_waktu
        $disposisiSelesaiQuery = DisposisiPenugasan::query()
            ->where('status_penugasan', 'selesai')
            ->when($days !== null && $days > 0, function ($q) use ($days) {
                $q->where('created_at', '>=', now()->subDays($days));
            });

        $totalDisposisiSelesai = (clone $disposisiSelesaiQuery)->count();
        $disposisiTepatWaktu = (clone $disposisiSelesaiQuery)
            ->whereHas('laporan', function ($q) use ($dateCheckSql) {
                $q->whereNotNull('selesai_at')
                    ->whereRaw($dateCheckSql);
            })
            ->count();

        $kepatuhanSla = $totalDisposisiSelesai > 0
            ? round(($disposisiTepatWaktu / $totalDisposisiSelesai) * 100, 1)
            : 100.0;

        // 4. Rating Kepuasan Warga
        $ratingQuery = UmpanBalik::query()
            ->when($days !== null && $days > 0, function ($q) use ($days) {
                $q->where('created_at', '>=', now()->subDays($days));
            });

        $totalReview = (clone $ratingQuery)->count();
        $avgRating = $totalReview > 0 ? round((float) (clone $ratingQuery)->avg('rating'), 1) : 0;

        return [
            'total_laporan' => $total,
            'menunggu' => $menunggu,
            'diproses' => $diproses,
            'selesai' => $selesai,
            'ditolak' => $ditolak,
            'persentase_selesai' => $persentaseSelesai,
            'avg_verifikasi_jam' => $avgVerifikasiJam,
            'avg_penyelesaian_hari' => $avgPenyelesaianHari,
            'kepatuhan_sla' => $kepatuhanSla,
            'disposisi_tepat_waktu' => $disposisiTepatWaktu,
            'total_disposisi_selesai' => $totalDisposisiSelesai,
            'avg_rating' => $avgRating,
            'total_review' => $totalReview,
        ];
    }

    /**
     * Dapatkan data tren laporan 6 bulan terakhir untuk Chart.js line chart.
     *
     * @return array{labels: string[], masuk: int[], selesai: int[]}
     */
    public function getMonthlyTrendChartData(): array
    {
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months->push([
                'key' => $date->format('Y-m'),
                'label' => $date->translatedFormat('M Y'),
                'start' => (clone $date)->startOfMonth(),
                'end' => (clone $date)->endOfMonth(),
            ]);
        }

        $masukData = [];
        $selesaiData = [];
        $labels = [];

        foreach ($months as $m) {
            $labels[] = $m['label'];

            $countMasuk = LaporanKerusakan::whereBetween('created_at', [$m['start'], $m['end']])->count();
            $countSelesai = LaporanKerusakan::where('status', 'selesai')
                ->whereBetween('selesai_at', [$m['start'], $m['end']])
                ->count();

            $masukData[] = $countMasuk;
            $selesaiData[] = $countSelesai;
        }

        return [
            'labels' => $labels,
            'masuk' => $masukData,
            'selesai' => $selesaiData,
        ];
    }

    /**
     * PBI-34: Dapatkan data grafik tren laporan kerusakan berdasarkan periode
     * (harian, mingguan, bulanan, tahunan) dan rentang tanggal (berdasarkan created_at).
     * Operasi murni READ-ONLY menggunakan agregasi database.
     *
     * @return array<string, mixed>
     */
    public function getTrendChartData(
        string $periode = 'bulanan',
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null
    ): array {
        $allowedPeriodes = ['harian', 'mingguan', 'bulanan', 'tahunan'];
        $periode = in_array($periode, $allowedPeriodes, true) ? $periode : 'bulanan';

        $tz = config('app.timezone', 'Asia/Jakarta');
        $start = $tanggalMulai ? Carbon::createFromFormat('Y-m-d', $tanggalMulai, $tz)->startOfDay() : null;
        $end = $tanggalAkhir ? Carbon::createFromFormat('Y-m-d', $tanggalAkhir, $tz)->endOfDay() : null;

        $driver = DB::getDriverName();
        $groupExpr = $this->resolveTrendGroupExpression($periode, $driver);

        $rows = LaporanKerusakan::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->selectRaw("{$groupExpr} as period_key")
            ->selectRaw('COUNT(id) as total_masuk')
            ->selectRaw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as total_selesai")
            ->groupByRaw($groupExpr)
            ->orderByRaw("{$groupExpr} ASC")
            ->get();

        $totalLaporan = (int) $rows->sum('total_masuk');
        $totalSelesai = (int) $rows->sum('total_selesai');

        $labels = [];
        $masukData = [];
        $selesaiData = [];
        $items = [];

        if ($totalLaporan > 0) {
            $indexed = $rows->keyBy('period_key');

            // Untuk periode harian dengan rentang tanggal eksplisit <= 62 hari, tampilkan setiap tanggal secara berurutan
            if ($periode === 'harian' && $start && $end && $start->diffInDays($end) <= 62) {
                $periodRange = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());
                foreach ($periodRange as $date) {
                    $key = $date->format('Y-m-d');
                    $row = $indexed->get($key);
                    $masuk = $row ? (int) $row->total_masuk : 0;
                    $selesai = $row ? (int) $row->total_selesai : 0;
                    $label = $this->formatTrendPeriodLabel($periode, $key);

                    $labels[] = $label;
                    $masukData[] = $masuk;
                    $selesaiData[] = $selesai;
                    $items[] = [
                        'key' => $key,
                        'label' => $label,
                        'jumlah' => $masuk,
                        'selesai' => $selesai,
                    ];
                }
            } else {
                foreach ($rows as $row) {
                    $key = (string) $row->period_key;
                    $masuk = (int) $row->total_masuk;
                    $selesai = (int) $row->total_selesai;
                    $label = $this->formatTrendPeriodLabel($periode, $key);

                    $labels[] = $label;
                    $masukData[] = $masuk;
                    $selesaiData[] = $selesai;
                    $items[] = [
                        'key' => $key,
                        'label' => $label,
                        'jumlah' => $masuk,
                        'selesai' => $selesai,
                    ];
                }
            }
        }

        $periodeLabels = [
            'harian' => 'Harian',
            'mingguan' => 'Mingguan',
            'bulanan' => 'Bulanan',
            'tahunan' => 'Tahunan',
        ];

        return [
            'periode' => $periode,
            'periode_label' => $periodeLabels[$periode],
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'labels' => $labels,
            'masuk' => $masukData,
            'selesai' => $selesaiData,
            'total_laporan' => $totalLaporan,
            'total_selesai' => $totalSelesai,
            'is_empty' => $totalLaporan === 0,
            'items' => $items,
        ];
    }

    /**
     * Ekspresi SQL pengelompokan waktu berdasarkan kolom created_at lintas driver database.
     */
    protected function resolveTrendGroupExpression(string $periode, string $driver): string
    {
        if ($driver === 'sqlite') {
            return match ($periode) {
                'harian' => "strftime('%Y-%m-%d', created_at)",
                'mingguan' => "strftime('%Y-%m', created_at) || '-W' || (((CAST(strftime('%d', created_at) AS INTEGER) - 1) / 7) + 1)",
                'tahunan' => "strftime('%Y', created_at)",
                default => "strftime('%Y-%m', created_at)",
            };
        }

        if ($driver === 'pgsql') {
            return match ($periode) {
                'harian' => "TO_CHAR(created_at, 'YYYY-MM-DD')",
                'mingguan' => "TO_CHAR(created_at, 'YYYY-MM') || '-W' || (FLOOR((EXTRACT(DAY FROM created_at) - 1) / 7) + 1)::int",
                'tahunan' => "TO_CHAR(created_at, 'YYYY')",
                default => "TO_CHAR(created_at, 'YYYY-MM')",
            };
        }

        // MySQL / MariaDB
        return match ($periode) {
            'harian' => "DATE_FORMAT(created_at, '%Y-%m-%d')",
            'mingguan' => "CONCAT(DATE_FORMAT(created_at, '%Y-%m'), '-W', FLOOR((DAY(created_at) - 1) / 7) + 1)",
            'tahunan' => "DATE_FORMAT(created_at, '%Y')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };
    }

    /**
     * Format label sumbu X dalam Bahasa Indonesia sesuai jenis periode.
     */
    protected function formatTrendPeriodLabel(string $periode, string $key): string
    {
        $months = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        if ($periode === 'harian' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $key, $m)) {
            $day = (int) $m[3];
            $monthName = $months[$m[2]] ?? $m[2];

            return "{$day} {$monthName} {$m[1]}";
        }

        if ($periode === 'mingguan' && preg_match('/^(\d{4})-(\d{2})-W(\d+)$/', $key, $m)) {
            $monthName = $months[$m[2]] ?? $m[2];

            return "Minggu ke-{$m[3]} ({$monthName} {$m[1]})";
        }

        if ($periode === 'bulanan' && preg_match('/^(\d{4})-(\d{2})$/', $key, $m)) {
            $monthName = $months[$m[2]] ?? $m[2];

            return "{$monthName} {$m[1]}";
        }

        return $key;
    }

    /**
     * Dapatkan distribusi laporan per kategori untuk Chart.js doughnut chart.
     *
     * @return array{labels: string[], data: int[], colors: string[]}
     */
    public function getCategoryDistributionChartData(): array
    {
        $kategoriList = KategoriInfrastruktur::withCount('laporan')->get();

        $labels = [];
        $data = [];
        $palette = ['#1F3A5F', '#0E7C86', '#F2A93B', '#10B981', '#6366F1', '#EC4899', '#8B5CF6'];

        foreach ($kategoriList as $idx => $kat) {
            $labels[] = $kat->nama_kategori;
            $data[] = $kat->laporan_count;
        }

        return [
            'labels' => $labels,
            'data' => $data,
            'colors' => array_slice($palette, 0, count($labels)),
        ];
    }

    /**
     * Dapatkan top 5 kecamatan dengan laporan terbanyak untuk Chart.js bar chart.
     *
     * @return array{labels: string[], data: int[], selesai: int[]}
     */
    public function getTopKecamatanChartData(int $limit = 6): array
    {
        $topKecamatan = Kecamatan::withCount(['laporan', 'laporan as selesai_count' => function ($q) {
            $q->where('status', 'selesai');
        }])
            ->orderByDesc('laporan_count')
            ->limit($limit)
            ->get();

        $labels = [];
        $data = [];
        $selesai = [];

        foreach ($topKecamatan as $kec) {
            $labels[] = $kec->nama_kecamatan;
            $data[] = $kec->laporan_count;
            $selesai[] = $kec->selesai_count;
        }

        return [
            'labels' => $labels,
            'data' => $data,
            'selesai' => $selesai,
        ];
    }

    /**
     * Dapatkan sebaran kepuasan bintang 1-5 untuk Chart.js.
     *
     * @return array{labels: string[], data: int[]}
     */
    public function getRatingDistributionChartData(): array
    {
        $ratings = UmpanBalik::select('rating', DB::raw('count(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->all();

        $labels = ['1 Bintang', '2 Bintang', '3 Bintang', '4 Bintang', '5 Bintang'];
        $data = [];

        for ($star = 1; $star <= 5; $star++) {
            $data[] = $ratings[$star] ?? 0;
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Ringkasan performa seluruh kecamatan untuk tabel analitik eksekutif.
     */
    public function getKecamatanPerformanceSummary(): Collection
    {
        return Kecamatan::withCount([
            'laporan',
            'laporan as menunggu_count' => function ($q) {
                $q->where('status', 'menunggu_verifikasi');
            },
            'laporan as diproses_count' => function ($q) {
                $q->where('status', 'diproses');
            },
            'laporan as selesai_count' => function ($q) {
                $q->where('status', 'selesai');
            },
        ])
            ->orderByDesc('laporan_count')
            ->get()
            ->map(function ($kec) {
                $kec->persentase_selesai = $kec->laporan_count > 0
                    ? round(($kec->selesai_count / $kec->laporan_count) * 100, 1)
                    : 0;

                return $kec;
            });
    }

    /**
     * PBI-35: Ambil data Tabel Ranking Kecamatan berdasarkan jumlah laporan kerusakan.
     * Dimulai dari tabel kecamatan dengan LEFT JOIN ke kelurahan & laporan_kerusakan
     * agar kecamatan tanpa laporan tetap tampil dengan jumlah 0.
     * Filter periode tanggal diletakkan pada klausa ON JOIN (berdasarkan created_at).
     * Operasi murni READ-ONLY.
     *
     * @return array<string, mixed>
     */
    public function getKecamatanRankingData(?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $start = $tanggalMulai ? Carbon::createFromFormat('Y-m-d', $tanggalMulai, $tz)->startOfDay() : null;
        $end = $tanggalAkhir ? Carbon::createFromFormat('Y-m-d', $tanggalAkhir, $tz)->endOfDay() : null;

        $rows = DB::table('kecamatan as kec')
            ->leftJoin('kelurahan as kel', 'kel.kecamatan_id', '=', 'kec.id')
            ->leftJoin('laporan_kerusakan as lap', function ($join) use ($start, $end) {
                $join->on('lap.kelurahan_id', '=', 'kel.id');
                if ($start !== null && $end !== null) {
                    $join->where('lap.created_at', '>=', $start)
                        ->where('lap.created_at', '<=', $end);
                }
            })
            ->select(
                'kec.id as kecamatan_id',
                'kec.kode_kecamatan',
                'kec.nama_kecamatan',
                DB::raw('COUNT(DISTINCT lap.id) as jumlah_aduan')
            )
            ->groupBy('kec.id', 'kec.kode_kecamatan', 'kec.nama_kecamatan')
            ->orderByDesc('jumlah_aduan')
            ->orderBy('kec.nama_kecamatan', 'asc')
            ->get();

        $totalKecamatan = $rows->count();
        $totalLaporan = (int) $rows->sum('jumlah_aduan');
        $isEmpty = $totalLaporan === 0;

        $items = [];
        if (! $isEmpty) {
            foreach ($rows->values() as $index => $row) {
                $items[] = [
                    'ranking' => $index + 1,
                    'kecamatan_id' => (int) $row->kecamatan_id,
                    'kode_kecamatan' => (string) $row->kode_kecamatan,
                    'nama_kecamatan' => (string) $row->nama_kecamatan,
                    'jumlah_aduan' => (int) $row->jumlah_aduan,
                ];
            }
        }

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'total_kecamatan' => $totalKecamatan,
            'total_laporan' => $totalLaporan,
            'is_empty' => $isEmpty,
            'items' => $items,
        ];
    }

    /**
     * PBI-36: Ambil data Indikator KPI Dinas (Jumlah Laporan Masuk, Jumlah Selesai,
     * Persentase Penyelesaian, status ketentuan SLA, dan Distribusi Aduan 30 Kecamatan).
     * Menggunakan ulang logika agregasi wilayah PBI-35 (getKecamatanRankingData) agar konsisten.
     * Operasi murni READ-ONLY berbasis created_at.
     *
     * @return array<string, mixed>
     */
    public function getKpiDinasData(?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $start = $tanggalMulai ? Carbon::createFromFormat('Y-m-d', $tanggalMulai, $tz)->startOfDay() : null;
        $end = $tanggalAkhir ? Carbon::createFromFormat('Y-m-d', $tanggalAkhir, $tz)->endOfDay() : null;

        $summary = DB::table('laporan_kerusakan')
            ->when($start !== null && $end !== null, function ($q) use ($start, $end) {
                $q->where('created_at', '>=', $start)
                    ->where('created_at', '<=', $end);
            })
            ->selectRaw('COUNT(id) as total_masuk')
            ->selectRaw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as total_selesai")
            ->selectRaw("SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) as total_menunggu")
            ->selectRaw("SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as total_diproses")
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as total_ditolak")
            ->first();

        $jumlahMasuk = (int) ($summary->total_masuk ?? 0);
        $jumlahSelesai = (int) ($summary->total_selesai ?? 0);
        $jumlahMenunggu = (int) ($summary->total_menunggu ?? 0);
        $jumlahDiproses = (int) ($summary->total_diproses ?? 0);
        $jumlahDitolak = (int) ($summary->total_ditolak ?? 0);
        $isEmpty = $jumlahMasuk === 0;

        // Pembulatan persentase konsisten ke 1 angka desimal (tanpa trailing .0)
        $persentasePenyelesaian = $isEmpty ? null : round(($jumlahSelesai / $jumlahMasuk) * 100, 1);
        $persentaseLabel = $persentasePenyelesaian === null
            ? '-'
            : rtrim(rtrim(number_format($persentasePenyelesaian, 1, '.', ''), '0'), '.').'%';

        // Gunakan ulang logika PBI-35 agar distribusi per kecamatan 100% konsisten
        $ranking = $this->getKecamatanRankingData($tanggalMulai, $tanggalAkhir);

        $distribusiLabels = array_map(fn (array $item) => $item['nama_kecamatan'], $ranking['items']);
        $distribusiData = array_map(fn (array $item) => $item['jumlah_aduan'], $ranking['items']);

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'is_empty' => $isEmpty,
            'jumlah_masuk' => $jumlahMasuk,
            'jumlah_selesai' => $jumlahSelesai,
            'jumlah_menunggu' => $jumlahMenunggu,
            'jumlah_diproses' => $jumlahDiproses,
            'jumlah_ditolak' => $jumlahDitolak,
            'persentase_penyelesaian' => $persentasePenyelesaian,
            'persentase_penyelesaian_label' => $persentaseLabel,
            // Bagian 0: Ketentuan SLA belum ditetapkan — jangan menampilkan angka SLA
            'sla_configured' => false,
            'sla_persentase' => null,
            'sla_pesan' => 'Ketentuan SLA belum ditetapkan.',
            'distribusi_kecamatan' => [
                'total_kecamatan' => $ranking['total_kecamatan'],
                'total_distribusi' => $ranking['total_laporan'],
                'labels' => $distribusiLabels,
                'data' => $distribusiData,
                'items' => $ranking['items'],
            ],
        ];
    }
}

<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;

class DashboardFilterValidator
{
    private const ALLOWED_PERIODES = ['harian', 'mingguan', 'bulanan', 'tahunan'];

    private const DATE_FORMAT_RULE = 'date_format:Y-m-d';

    private const ISO_DATE_PATTERN = '/^\d{4}-\d{2}-\d{2}$/';

    private const ERR_INVALID_DATE_FORMAT = 'Format rentang tanggal tidak valid.';

    private const ERR_PAIRED_DATE_REQUIRED = 'Rentang tanggal tidak valid. Tanggal awal dan tanggal akhir harus diisi secara berpasangan.';

    private const PERIODE_LABELS = [
        'harian' => 'Harian',
        'mingguan' => 'Mingguan',
        'bulanan' => 'Bulanan',
        'tahunan' => 'Tahunan',
    ];

    /**
     * Parse rentang tanggal Y-m-d menjadi batas Carbon [startOfDay, endOfDay] sesuai timezone aplikasi.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public static function parseDateRange(?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        return [
            $tanggalMulai ? Carbon::createFromFormat('Y-m-d', $tanggalMulai, $tz)->startOfDay() : null,
            $tanggalAkhir ? Carbon::createFromFormat('Y-m-d', $tanggalAkhir, $tz)->endOfDay() : null,
        ];
    }

    /**
     * Ekstrak dan validasi parameter filter Grafik Tren PBI-34.
     *
     * @return array{periode: string, tanggal_mulai: ?string, tanggal_akhir: ?string, validator: ValidationValidator, error: ?string}
     */
    public function extractTrendFilters(Request $request): array
    {
        $validator = $this->makeTrendValidator($request);
        $periode = $this->queryString($request, 'periode') ?? 'bulanan';
        $error = null;

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            if (! in_array($periode, self::ALLOWED_PERIODES, true)) {
                $periode = 'bulanan';
            }
        }

        return [
            'periode' => $periode,
            'tanggal_mulai' => $this->queryString($request, 'tanggal_mulai'),
            'tanggal_akhir' => $this->queryString($request, 'tanggal_akhir'),
            'validator' => $validator,
            'error' => $error,
        ];
    }

    /**
     * Ekstrak pasangan tanggal filter dengan fallback nama query parameter.
     *
     * @return array{tanggal_mulai: ?string, tanggal_akhir: ?string, validator: ValidationValidator, error: ?string}
     */
    public function extractDatePair(Request $request, string $startKey, string $endKey, ?string $fallbackPrefix = null): array
    {
        $tanggalMulai = $this->queryString($request, $startKey)
            ?? ($fallbackPrefix ? $this->queryString($request, "{$fallbackPrefix}_tanggal_mulai") : null);
        $tanggalAkhir = $this->queryString($request, $endKey)
            ?? ($fallbackPrefix ? $this->queryString($request, "{$fallbackPrefix}_tanggal_akhir") : null);

        $validator = $this->makePairedDateValidator($tanggalMulai, $tanggalAkhir);

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'validator' => $validator,
            'error' => $validator->fails() ? $validator->errors()->first() : null,
        ];
    }

    /**
     * Validator filter jenis periode & rentang tanggal PBI-34.
     */
    public function makeTrendValidator(Request $request): ValidationValidator
    {
        $tanggalMulai = $this->queryString($request, 'tanggal_mulai');
        $tanggalAkhirRules = ['nullable', self::DATE_FORMAT_RULE];

        if ($tanggalMulai !== null && preg_match(self::ISO_DATE_PATTERN, $tanggalMulai)) {
            $tanggalAkhirRules[] = 'after_or_equal:tanggal_mulai';
        }

        return Validator::make($request->query(), [
            'periode' => ['nullable', 'in:harian,mingguan,bulanan,tahunan'],
            'tanggal_mulai' => ['nullable', self::DATE_FORMAT_RULE],
            'tanggal_akhir' => $tanggalAkhirRules,
        ], [
            'periode.in' => 'Jenis periode tidak valid. Pilih harian, mingguan, bulanan, atau tahunan.',
            'tanggal_mulai.date_format' => self::ERR_INVALID_DATE_FORMAT,
            'tanggal_akhir.date_format' => self::ERR_INVALID_DATE_FORMAT,
            'tanggal_akhir.after_or_equal' => 'Tanggal awal tidak boleh lebih besar daripada tanggal akhir.',
        ]);
    }

    /**
     * Validator filter periode tanggal berpasangan (PBI-35 & PBI-36).
     */
    public function makePairedDateValidator(?string $tanggalMulai, ?string $tanggalAkhir): ValidationValidator
    {
        $tanggalAkhirRules = ['nullable', 'required_with:tanggal_mulai', self::DATE_FORMAT_RULE];
        if ($tanggalMulai !== null && preg_match(self::ISO_DATE_PATTERN, $tanggalMulai)) {
            $tanggalAkhirRules[] = 'after_or_equal:tanggal_mulai';
        }

        return Validator::make([
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
        ], [
            'tanggal_mulai' => ['nullable', 'required_with:tanggal_akhir', self::DATE_FORMAT_RULE],
            'tanggal_akhir' => $tanggalAkhirRules,
        ], [
            'tanggal_mulai.required_with' => self::ERR_PAIRED_DATE_REQUIRED,
            'tanggal_akhir.required_with' => self::ERR_PAIRED_DATE_REQUIRED,
            'tanggal_mulai.date_format' => self::ERR_INVALID_DATE_FORMAT,
            'tanggal_akhir.date_format' => self::ERR_INVALID_DATE_FORMAT,
            'tanggal_akhir.after_or_equal' => 'Rentang tanggal tidak valid. Tanggal awal tidak boleh lebih besar daripada tanggal akhir.',
        ]);
    }

    /**
     * Payload grafik tren kosong yang aman saat terjadi error validasi/database.
     *
     * @return array<string, mixed>
     */
    public function emptyTrendPayload(string $periode, ?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        return [
            'periode' => $periode,
            'periode_label' => self::PERIODE_LABELS[$periode] ?? 'Bulanan',
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'labels' => [],
            'masuk' => [],
            'selesai' => [],
            'total_laporan' => 0,
            'total_selesai' => 0,
            'is_empty' => true,
            'items' => [],
        ];
    }

    /**
     * Payload ranking kecamatan kosong yang aman saat terjadi error validasi/database.
     *
     * @return array<string, mixed>
     */
    public function emptyRankingPayload(?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'total_kecamatan' => 0,
            'total_laporan' => 0,
            'is_empty' => true,
            'items' => [],
        ];
    }

    /**
     * Payload KPI dinas kosong yang aman saat terjadi error validasi/database.
     *
     * @return array<string, mixed>
     */
    public function emptyKpiPayload(?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'is_empty' => true,
            'jumlah_masuk' => 0,
            'jumlah_selesai' => 0,
            'jumlah_menunggu' => 0,
            'jumlah_diproses' => 0,
            'jumlah_ditolak' => 0,
            'persentase_penyelesaian' => null,
            'persentase_penyelesaian_label' => '-',
            'sla_configured' => false,
            'sla_persentase' => null,
            'sla_pesan' => 'Ketentuan SLA belum ditetapkan.',
            'distribusi_kecamatan' => [
                'total_kecamatan' => 0,
                'total_distribusi' => 0,
                'labels' => [],
                'data' => [],
                'items' => [],
            ],
        ];
    }

    /**
     * Ekstrak seluruh filter halaman Dashboard Eksekutif (PBI-34, PBI-35, PBI-36).
     *
     * @return array{trend: array<string, mixed>, ranking: array<string, mixed>, kpi: array<string, mixed>}
     */
    public function extractExecutiveFilters(Request $request): array
    {
        return [
            'trend' => $this->extractTrendFilters($request),
            'ranking' => $this->extractDatePair($request, 'ranking_tanggal_mulai', 'ranking_tanggal_akhir'),
            'kpi' => $this->extractDatePair($request, 'kpi_tanggal_mulai', 'kpi_tanggal_akhir'),
        ];
    }

    /**
     * Susun state dasar variabel view untuk filter Dashboard Eksekutif.
     *
     * @param  array{trend: array<string, mixed>, ranking: array<string, mixed>, kpi: array<string, mixed>}  $filters
     * @return array<string, mixed>
     */
    public function buildExecutiveBaseState(?int $days, array $filters): array
    {
        return [
            'days' => $days,
            'trendPeriode' => $filters['trend']['periode'],
            'trendTanggalMulai' => $filters['trend']['tanggal_mulai'],
            'trendTanggalAkhir' => $filters['trend']['tanggal_akhir'],
            'trendError' => $filters['trend']['error'],
            'rankingTanggalMulai' => $filters['ranking']['tanggal_mulai'],
            'rankingTanggalAkhir' => $filters['ranking']['tanggal_akhir'],
            'rankingError' => $filters['ranking']['error'],
            'kpiTanggalMulai' => $filters['kpi']['tanggal_mulai'],
            'kpiTanggalAkhir' => $filters['kpi']['tanggal_akhir'],
            'kpiError' => $filters['kpi']['error'],
        ];
    }

    /**
     * Payload fallback lengkap untuk Dashboard Eksekutif saat terjadi gangguan database global.
     *
     * @param  array{trend: array<string, mixed>, ranking: array<string, mixed>, kpi: array<string, mixed>}  $filters
     * @return array<string, mixed>
     */
    public function buildExecutiveDbFallback(array $filters): array
    {
        return array_merge($this->emptyExecutiveBundle(), [
            'trendData' => $this->emptyTrendPayload(
                $filters['trend']['periode'],
                $filters['trend']['tanggal_mulai'],
                $filters['trend']['tanggal_akhir']
            ),
            'trendDbError' => 'Data grafik tren gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            'rankingData' => $this->emptyRankingPayload($filters['ranking']['tanggal_mulai'], $filters['ranking']['tanggal_akhir']),
            'rankingDbError' => 'Data ranking kecamatan gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
            'kpiData' => $this->emptyKpiPayload($filters['kpi']['tanggal_mulai'], $filters['kpi']['tanggal_akhir']),
            'kpiDbError' => 'Data KPI dinas gagal dimuat karena gangguan koneksi database. Silakan coba kembali.',
        ]);
    }

    /**
     * Payload fallback metrik & grafik dasar Dashboard Eksekutif.
     *
     * @return array<string, mixed>
     */
    public function emptyExecutiveBundle(): array
    {
        return [
            'metrics' => [
                'total_laporan' => 0,
                'menunggu' => 0,
                'diproses' => 0,
                'selesai' => 0,
                'ditolak' => 0,
                'persentase_selesai' => 0,
                'avg_verifikasi_jam' => 0,
                'avg_penyelesaian_hari' => 0,
                'kepatuhan_sla' => 0,
                'disposisi_tepat_waktu' => 0,
                'total_disposisi_selesai' => 0,
                'avg_rating' => 0,
                'total_review' => 0,
            ],
            'monthlyTrend' => ['labels' => [], 'masuk' => [], 'selesai' => []],
            'categoryDistribution' => ['labels' => [], 'data' => [], 'colors' => []],
            'topKecamatan' => ['labels' => [], 'data' => [], 'selesai' => []],
            'ratingDistribution' => ['labels' => [], 'data' => []],
            'kecamatanSummary' => collect(),
            'recentReports' => collect(),
        ];
    }

    private function queryString(Request $request, string $key): ?string
    {
        return $request->filled($key) ? (string) $request->query($key) : null;
    }
}


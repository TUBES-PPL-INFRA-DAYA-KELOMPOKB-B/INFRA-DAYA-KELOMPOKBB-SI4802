<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RekapService
{
    public const WIB_TIMEZONE = 'Asia/Jakarta';

    private const ISO_DATETIME_FORMAT = 'Y-m-d H:i:s';

    private const DISPLAY_DATE_FORMAT = 'j F Y';

    private const WIB_SUFFIX = ' (WIB)';

    public const PER_PAGE = 20;

    /** @var list<string> */
    public const EXPORT_FORMATS = ['pdf', 'xlsx'];

    /** @var list<string> */
    public const VALID_STATUSES = [
        'menunggu_verifikasi',
        'diproses',
        'selesai',
        'ditolak',
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    /** @var list<string> */
    private const PREVIEW_COLUMNS = [
        'laporan_kerusakan.id',
        'laporan_kerusakan.nomor_tiket',
        'laporan_kerusakan.kategori_id',
        'laporan_kerusakan.kelurahan_id',
        'laporan_kerusakan.judul',
        'laporan_kerusakan.status',
        'laporan_kerusakan.prioritas',
        'laporan_kerusakan.created_at',
        'laporan_kerusakan.updated_at',
    ];

    /** @var list<string> */
    private const EXPORT_COLUMNS = [
        'laporan_kerusakan.id',
        'laporan_kerusakan.nomor_tiket',
        'laporan_kerusakan.kategori_id',
        'laporan_kerusakan.kelurahan_id',
        'laporan_kerusakan.judul',
        'laporan_kerusakan.status',
        'laporan_kerusakan.created_at',
    ];

    /** @var list<string> */
    private const DETAIL_COLUMNS = [
        'id', 'nomor_tiket', 'kelurahan_id', 'kategori_id', 'judul', 'deskripsi_kondisi',
        'latitude', 'longitude', 'foto_bukti_sebelum', 'foto_bukti_sesudah', 'status',
        'prioritas', 'alasan_penolakan', 'catatan_perbaikan', 'selesai_at', 'created_at', 'updated_at',
    ];

    /** @var list<string> */
    private const BASE_RELATIONS = [
        'kategori:id,nama_kategori',
        'kelurahan:id,kecamatan_id,nama_kelurahan',
        'kelurahan.kecamatan:id,nama_kecamatan',
    ];

    /**
     * Menentukan periode default: tanggal 1 bulan berjalan s.d. hari ini dalam WIB.
     *
     * @return array{tanggal_mulai: string, tanggal_akhir: string}
     */
    public function getDefaultPeriod(?CarbonInterface $referenceTime = null): array
    {
        $nowWib = $referenceTime
            ? CarbonImmutable::instance($referenceTime)->setTimezone(self::WIB_TIMEZONE)
            : CarbonImmutable::now(self::WIB_TIMEZONE);

        return [
            'tanggal_mulai' => $nowWib->startOfMonth()->toDateString(),
            'tanggal_akhir' => $nowWib->toDateString(),
        ];
    }

    /**
     * Memvalidasi format tanggal Y-m-d dan validitas kalender secara ketat.
     */
    public function isValidCalendarDate(?string $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $trimmed));

        return checkdate($month, $day, $year);
    }

    /**
     * Memvalidasi dan menentukan periode tanggal mulai dan tanggal akhir.
     *
     * @return array{valid: bool, errors: array<string, string>, tanggal_mulai: ?string, tanggal_akhir: ?string}
     */
    public function validatePeriodInput(mixed $tanggalMulai, mixed $tanggalAkhir, bool $hasExplicitInput): array
    {
        if (! $hasExplicitInput) {
            $default = $this->getDefaultPeriod();

            return ['valid' => true, 'errors' => [], ...$default];
        }

        $errors = [];
        [$startStr, $startError] = $this->validateDateField($tanggalMulai, 'Tanggal mulai');
        [$endStr, $endError] = $this->validateDateField($tanggalAkhir, 'Tanggal akhir');

        if ($startError !== null) {
            $errors['tanggal_mulai'] = $startError;
        }
        if ($endError !== null) {
            $errors['tanggal_akhir'] = $endError;
        }
        if ($errors === [] && $startStr > $endStr) {
            $errors['tanggal_mulai'] = 'Tanggal mulai tidak boleh melebihi tanggal akhir.';
        }

        $isValid = $errors === [];

        return [
            'valid' => $isValid,
            'errors' => $errors,
            'tanggal_mulai' => $isValid ? $startStr : null,
            'tanggal_akhir' => $isValid ? $endStr : null,
        ];
    }

    /**
     * Membentuk batas waktu [batas_awal, batas_akhir_eksklusif) dalam WIB dan zona waktu penyimpanan.
     *
     * @return array{
     *     start_wib: CarbonImmutable,
     *     end_exclusive_wib: CarbonImmutable,
     *     start_storage: CarbonImmutable,
     *     end_exclusive_storage: CarbonImmutable,
     *     start_sql: string,
     *     end_exclusive_sql: string
     * }
     */
    public function buildPeriodBoundaries(string $tanggalMulai, string $tanggalAkhir, ?string $storageTimezone = null): array
    {
        $targetTimezone = $this->resolveStorageTimezone($storageTimezone);
        $startWib = $this->parseWibStartOfDay($tanggalMulai);
        $endExclusiveWib = $this->parseWibStartOfDay($tanggalAkhir)->addDay();

        $startStorage = $startWib->setTimezone($targetTimezone);
        $endExclusiveStorage = $endExclusiveWib->setTimezone($targetTimezone);

        return [
            'start_wib' => $startWib,
            'end_exclusive_wib' => $endExclusiveWib,
            'start_storage' => $startStorage,
            'end_exclusive_storage' => $endExclusiveStorage,
            'start_sql' => $startStorage->format(self::ISO_DATETIME_FORMAT),
            'end_exclusive_sql' => $endExclusiveStorage->format(self::ISO_DATETIME_FORMAT),
        ];
    }

    /**
     * Menghitung persentase penyelesaian: (Selesai / Total) * 100%, maksimal 2 desimal.
     */
    public function calculateCompletionPercentage(int $selesai, int $total): ?float
    {
        return $total <= 0 ? null : round(($selesai / $total) * 100, 2);
    }

    /**
     * Memformat persentase penyelesaian untuk tampilan (atau "—" jika total nol).
     */
    public function formatCompletionPercentage(int $selesai, int $total): string
    {
        $percentage = $this->calculateCompletionPercentage($selesai, $total);
        if ($percentage === null) {
            return '—';
        }

        $formatted = rtrim(rtrim(number_format($percentage, 2, ',', '.'), '0'), ',');

        return "{$formatted}%";
    }

    /**
     * Membentuk label periode aktif dalam bahasa Indonesia (WIB).
     */
    public function formatActivePeriodLabel(string $tanggalMulai, string $tanggalAkhir): string
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $tanggalMulai, self::WIB_TIMEZONE)->locale('id');
        $end = CarbonImmutable::createFromFormat('Y-m-d', $tanggalAkhir, self::WIB_TIMEZONE)->locale('id');

        if ($tanggalMulai === $tanggalAkhir) {
            return $start->translatedFormat(self::DISPLAY_DATE_FORMAT).self::WIB_SUFFIX;
        }
        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->translatedFormat('j').'–'.$end->translatedFormat(self::DISPLAY_DATE_FORMAT).self::WIB_SUFFIX;
        }

        return $start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT).self::WIB_SUFFIX;
    }

    /**
     * Membangun Query Eloquent terfilter untuk rekap laporan periodik (PBI-37).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildBaseQuery(array $filters = [], ?string $storageTimezone = null): Builder
    {
        $query = LaporanKerusakan::query();

        $this->applyPeriodFilter($query, $filters['tanggal_mulai'] ?? null, $filters['tanggal_akhir'] ?? null, $storageTimezone);
        $this->applyStatusFilter($query, $filters['status'] ?? null);
        $this->applyOptionalFilters($query, $filters);

        return $query;
    }

    /**
     * Membangun Query Eloquent terfilter dengan eager loading untuk ekspor Excel/PDF.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildQuery(array $filters = []): Builder
    {
        return $this->buildBaseQuery($filters)
            ->with(array_merge(self::BASE_RELATIONS, [
                'warga:id,name,email,phone',
                'disposisi:id,laporan_id,petugas_id,nomor_surat_tugas,status_penugasan',
                'disposisi.petugas:id,name',
                'umpanBalik:id,laporan_id,rating,komentar',
            ]))
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc');
    }

    /**
     * Mengambil data rekap periodik (ringkasan + tabel terpaginasi) dalam satu pemuatan konsisten (AC37-20).
     *
     * @param  array<string, mixed>  $filters
     */
    public function getRekapData(
        array $filters = [],
        int $page = 1,
        int $perPage = self::PER_PAGE,
        ?string $storageTimezone = null
    ): array {
        $baseQuery = $this->buildBaseQuery($filters, $storageTimezone);
        $counts = $this->aggregateStatusCounts($baseQuery);
        $lastPage = max(1, (int) ceil($counts['total'] / $perPage));

        if ($page > $lastPage) {
            return [
                'redirect_to_page' => $lastPage,
                'stats' => $this->buildStatsSummary($counts, 0.0),
                'laporanList' => null,
                'updatedAtWib' => CarbonImmutable::now(self::WIB_TIMEZONE),
            ];
        }

        $avgRating = $this->calculateAverageRating($baseQuery);
        $laporanList = $this->applyPreviewProjection(clone $baseQuery, self::PREVIEW_COLUMNS)
            ->paginate($perPage, ['laporan_kerusakan.*'], 'page', $page)
            ->withQueryString();

        return [
            'redirect_to_page' => null,
            'stats' => $this->buildStatsSummary($counts, $avgRating),
            'laporanList' => $laporanList,
            'updatedAtWib' => CarbonImmutable::now(self::WIB_TIMEZONE),
        ];
    }

    /**
     * Mengambil detail satu laporan untuk tampilan baca-saja tanpa informasi akun sensitif (AC37-16, AC37-24).
     */
    public function findLaporanDetail(int $id): ?LaporanKerusakan
    {
        return LaporanKerusakan::query()
            ->select(self::DETAIL_COLUMNS)
            ->with(array_merge(self::BASE_RELATIONS, [
                'riwayatStatus:id,laporan_id,user_id,status,keterangan,created_at',
                'riwayatStatus.user:id,name,role',
                'disposisi:id,laporan_id,petugas_id,nomor_surat_tugas,status_penugasan,tanggal_disposisi,tenggat_waktu',
                'disposisi.petugas:id,name',
                'umpanBalik:id,laporan_id,rating,kecepatan_penanganan,kualitas_perbaikan,komentar,created_at',
            ]))
            ->find($id);
    }

    /**
     * Mendapatkan data terpaginasi untuk preview di halaman web.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return $this->buildQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * Mendapatkan seluruh koleksi data terfilter untuk keperluan ekspor.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, LaporanKerusakan>
     */
    public function getCollection(array $filters = []): Collection
    {
        return $this->buildQuery($filters)->get();
    }

    /**
     * Menghitung statistik ringkasan berdasarkan filter yang aktif.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float|string|null>
     */
    public function getSummaryStats(array $filters = []): array
    {
        return $this->getRekapData($filters, 1, self::PER_PAGE)['stats'];
    }

    /**
     * Opsi dropdown filter (Kecamatan dan Kategori).
     *
     * @return array{kecamatanList: Collection, kategoriList: Collection}
     */
    public function getFilterOptions(): array
    {
        return [
            'kecamatanList' => Kecamatan::query()->orderBy('nama_kecamatan')->get(),
            'kategoriList' => KategoriInfrastruktur::query()->orderBy('nama_kategori')->get(),
        ];
    }

    /**
     * Menerjemahkan kode status menjadi label Indonesia baku.
     */
    public function mapStatusLabel(?string $status): string
    {
        if ($status === null || $status === '') {
            return '-';
        }

        return self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Memvalidasi parameter ekspor PBI-38 di sisi server secara ketat (AC38-05, AC38-06).
     *
     * @return array{valid: bool, errors: array<string, string>, params: array<string, mixed>}
     */
    public function validateExportParameters(
        mixed $tanggalMulai,
        mixed $tanggalAkhir,
        mixed $kategoriId,
        mixed $kecamatanId,
        mixed $format
    ): array {
        $period = $this->validatePeriodInput($tanggalMulai, $tanggalAkhir, true);
        $errors = $period['errors'];

        [$resolvedKategoriId, $kategoriError] = $this->validateMasterIdFilter(
            $kategoriId,
            KategoriInfrastruktur::class,
            'Kategori infrastruktur'
        );
        if ($kategoriError !== null) {
            $errors['kategori_id'] = $kategoriError;
        }

        [$resolvedKecamatanId, $kecamatanError] = $this->validateMasterIdFilter(
            $kecamatanId,
            Kecamatan::class,
            'Kecamatan'
        );
        if ($kecamatanError !== null) {
            $errors['kecamatan_id'] = $kecamatanError;
        }

        [$resolvedFormat, $formatError] = $this->validateExportFormat($format);
        if ($formatError !== null) {
            $errors['format'] = $formatError;
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'params' => [
                'tanggal_mulai' => $period['tanggal_mulai'],
                'tanggal_akhir' => $period['tanggal_akhir'],
                'kategori_id' => $resolvedKategoriId,
                'kecamatan_id' => $resolvedKecamatanId,
                'format' => $resolvedFormat,
            ],
        ];
    }

    /**
     * Membentuk nama berkas ekspor sesuai format dan waktu ekspor WIB (AC38-18).
     */
    public function buildExportFilename(string $format, ?CarbonInterface $exportedAt = null): string
    {
        $wib = $exportedAt
            ? CarbonImmutable::instance($exportedAt)->setTimezone(self::WIB_TIMEZONE)
            : CarbonImmutable::now(self::WIB_TIMEZONE);

        $ext = strtolower($format) === 'xlsx' ? 'xlsx' : 'pdf';

        return 'rekap-laporan-periodik-'.$wib->format('Ymd-His').".{$ext}";
    }

    /**
     * Mengambil himpunan data ekspor lintas halaman dan ringkasan konsisten dalam satu proses baca.
     *
     * @param  array{tanggal_mulai: string, tanggal_akhir: string, kategori_id?: ?int, kecamatan_id?: ?int}  $filters
     */
    public function getExportSnapshot(array $filters, ?string $storageTimezone = null): array
    {
        $tanggalMulai = $filters['tanggal_mulai'];
        $tanggalAkhir = $filters['tanggal_akhir'];
        $kategoriId = $filters['kategori_id'] ?? null;
        $kecamatanId = $filters['kecamatan_id'] ?? null;

        $queryFilters = [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'kategori_id' => $kategoriId,
            'kecamatan_id' => $kecamatanId,
        ];

        $laporanList = $this->applyPreviewProjection($this->buildBaseQuery($queryFilters, $storageTimezone), self::EXPORT_COLUMNS)->get();
        $counts = $this->countStatusesFromCollection($laporanList);
        $exportedAtWib = CarbonImmutable::now(self::WIB_TIMEZONE);

        return [
            'laporanList' => $laporanList,
            'stats' => $this->buildStatsSummary($counts),
            'meta' => [
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_akhir' => $tanggalAkhir,
                'periode_label' => $this->formatActivePeriodLabel($tanggalMulai, $tanggalAkhir),
                'kategori_label' => $this->resolveMasterLabel(KategoriInfrastruktur::class, 'nama_kategori', $kategoriId, 'Semua Kategori', 'Kategori Tidak Dikenal'),
                'kecamatan_label' => $this->resolveMasterLabel(Kecamatan::class, 'nama_kecamatan', $kecamatanId, 'Semua Kecamatan', 'Kecamatan Tidak Dikenal'),
                'dasar_tanggal' => 'Berdasarkan tanggal pembuatan laporan (created_at) dalam WIB',
                'dasar_status' => 'Status merupakan kondisi terbaru saat data ekspor dibaca',
                'exported_at_wib' => $exportedAtWib,
                'exported_at_label' => $exportedAtWib->locale('id')->translatedFormat('d F Y, H:i:s').' WIB',
            ],
        ];
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function validateDateField(mixed $raw, string $label): array
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            return [$value, "{$label} wajib diisi."];
        }
        if (! $this->isValidCalendarDate($value)) {
            return [$value, "Format atau nilai ".strtolower($label)." tidak valid."];
        }

        return [$value, null];
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private function validateMasterIdFilter(mixed $rawId, string $modelClass, string $label): array
    {
        $raw = is_scalar($rawId) ? trim((string) $rawId) : '';
        if ($rawId === null || $raw === '') {
            return [null, null];
        }
        if (! is_scalar($rawId) || ! preg_match('/^[1-9]\d*$/', $raw)) {
            return [null, "{$label} tidak tersedia atau tidak valid."];
        }

        $candidateId = (int) $raw;
        if (! $modelClass::query()->whereKey($candidateId)->exists()) {
            return [null, "{$label} yang dipilih tidak tersedia."];
        }

        return [$candidateId, null];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function validateExportFormat(mixed $format): array
    {
        $formatRaw = is_scalar($format) ? strtolower(trim((string) $format)) : '';
        if ($formatRaw === '') {
            return [null, 'Format ekspor wajib dipilih (PDF atau XLSX).'];
        }
        if (! in_array($formatRaw, self::EXPORT_FORMATS, true)) {
            return [null, 'Format ekspor tidak didukung. Pilih PDF atau XLSX.'];
        }

        return [$formatRaw, null];
    }

    private function resolveStorageTimezone(?string $storageTimezone): string
    {
        return $storageTimezone ?: config('app.timezone', 'UTC');
    }

    private function parseWibStartOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(self::ISO_DATETIME_FORMAT, "{$date} 00:00:00", self::WIB_TIMEZONE);
    }

    private function toStorageSqlBoundary(string $date, bool $endExclusive, string $targetTimezone): string
    {
        $wib = $this->parseWibStartOfDay($date);
        $adjusted = $endExclusive ? $wib->addDay() : $wib;

        return $adjusted->setTimezone($targetTimezone)->format(self::ISO_DATETIME_FORMAT);
    }

    private function applyPeriodFilter(Builder $query, mixed $mulai, mixed $akhir, ?string $storageTimezone): void
    {
        if (! empty($mulai) && ! empty($akhir)) {
            $bounds = $this->buildPeriodBoundaries((string) $mulai, (string) $akhir, $storageTimezone);
            $query->where('laporan_kerusakan.created_at', '>=', $bounds['start_sql'])
                ->where('laporan_kerusakan.created_at', '<', $bounds['end_exclusive_sql']);

            return;
        }

        $targetTimezone = $this->resolveStorageTimezone($storageTimezone);
        if (! empty($mulai)) {
            $query->where('laporan_kerusakan.created_at', '>=', $this->toStorageSqlBoundary((string) $mulai, false, $targetTimezone));
        } elseif (! empty($akhir)) {
            $query->where('laporan_kerusakan.created_at', '<', $this->toStorageSqlBoundary((string) $akhir, true, $targetTimezone));
        }
    }

    private function applyStatusFilter(Builder $query, mixed $status): void
    {
        if (! empty($status)) {
            $query->where('laporan_kerusakan.status', $status);

            return;
        }

        $query->whereIn('laporan_kerusakan.status', self::VALID_STATUSES);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyOptionalFilters(Builder $query, array $filters): void
    {
        $kecamatanId = $filters['kecamatan_id'] ?? null;
        if (! empty($kecamatanId)) {
            $query->whereHas('kelurahan', fn (Builder $q) => $q->where('kecamatan_id', $kecamatanId));
        }

        foreach (['kelurahan_id', 'kategori_id', 'prioritas'] as $column) {
            if (! empty($filters[$column])) {
                $query->where("laporan_kerusakan.{$column}", $filters[$column]);
            }
        }

        $search = $filters['search'] ?? null;
        if (! empty($search)) {
            $term = trim((string) $search);
            $query->where(function (Builder $q) use ($term): void {
                $q->where('laporan_kerusakan.nomor_tiket', 'like', "%{$term}%")
                    ->orWhere('laporan_kerusakan.judul', 'like', "%{$term}%")
                    ->orWhere('laporan_kerusakan.deskripsi_kondisi', 'like', "%{$term}%")
                    ->orWhereHas('warga', fn (Builder $w) => $w->where('name', 'like', "%{$term}%"));
            });
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function applyPreviewProjection(Builder $query, array $columns): Builder
    {
        return $query
            ->select($columns)
            ->with(self::BASE_RELATIONS)
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc');
    }

    /**
     * @return array{total: int, menunggu: int, diproses: int, selesai: int, ditolak: int}
     */
    private function aggregateStatusCounts(Builder $baseQuery): array
    {
        $statusCounts = (clone $baseQuery)
            ->selectRaw('laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.status')
            ->pluck('aggregate', 'status');

        return $this->mapStatusCounts(
            (int) ($statusCounts['menunggu_verifikasi'] ?? 0),
            (int) ($statusCounts['diproses'] ?? 0),
            (int) ($statusCounts['selesai'] ?? 0),
            (int) ($statusCounts['ditolak'] ?? 0)
        );
    }

    /**
     * @param  Collection<int, LaporanKerusakan>  $laporanList
     * @return array{total: int, menunggu: int, diproses: int, selesai: int, ditolak: int}
     */
    private function countStatusesFromCollection(Collection $laporanList): array
    {
        return $this->mapStatusCounts(
            $laporanList->where('status', 'menunggu_verifikasi')->count(),
            $laporanList->where('status', 'diproses')->count(),
            $laporanList->where('status', 'selesai')->count(),
            $laporanList->where('status', 'ditolak')->count()
        );
    }

    /**
     * @return array{total: int, menunggu: int, diproses: int, selesai: int, ditolak: int}
     */
    private function mapStatusCounts(int $menunggu, int $diproses, int $selesai, int $ditolak): array
    {
        return [
            'total' => $menunggu + $diproses + $selesai + $ditolak,
            'menunggu' => $menunggu,
            'diproses' => $diproses,
            'selesai' => $selesai,
            'ditolak' => $ditolak,
        ];
    }

    /**
     * @param  array{total: int, menunggu: int, diproses: int, selesai: int, ditolak: int}  $counts
     * @return array<string, int|float|string|null>
     */
    private function buildStatsSummary(array $counts, ?float $avgRating = null): array
    {
        $stats = [
            ...$counts,
            'persentase_penyelesaian' => $this->calculateCompletionPercentage($counts['selesai'], $counts['total']),
            'persentase_label' => $this->formatCompletionPercentage($counts['selesai'], $counts['total']),
        ];

        if ($avgRating !== null) {
            $stats['avg_rating'] = $avgRating;
        }

        return $stats;
    }

    private function calculateAverageRating(Builder $baseQuery): float
    {
        $filteredIdsQuery = (clone $baseQuery)->select('laporan_kerusakan.id');
        $avgRatingRaw = UmpanBalik::query()->whereIn('laporan_id', $filteredIdsQuery)->avg('rating');

        return $avgRatingRaw !== null ? round((float) $avgRatingRaw, 1) : 0.0;
    }

    private function resolveMasterLabel(string $modelClass, string $column, mixed $id, string $defaultLabel, string $fallbackLabel): string
    {
        if (empty($id)) {
            return $defaultLabel;
        }

        return $modelClass::query()->whereKey($id)->value($column) ?? $fallbackLabel;
    }
}

<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\LaporanKerusakan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RekapService
{
    public const WIB_TIMEZONE = RekapPeriod::WIB_TIMEZONE;

    private const ISO_DATETIME_FORMAT = 'Y-m-d H:i:s';

    private const DISPLAY_DATE_FORMAT = 'j F Y';

    private const WIB_SUFFIX = ' (WIB)';

    public const PER_PAGE = 20;

    /** @var list<string> */
    public const EXPORT_FORMATS = RekapExportValidation::EXPORT_FORMATS;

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
        return RekapPeriod::getDefaultPeriod($referenceTime);
    }

    /**
     * Memvalidasi format tanggal Y-m-d dan validitas kalender secara ketat.
     */
    public function isValidCalendarDate(?string $value): bool
    {
        return RekapPeriod::isValidCalendarDate($value);
    }

    /**
     * Memvalidasi dan menentukan periode tanggal mulai dan tanggal akhir.
     *
     * @return array{valid: bool, errors: array<string, string>, tanggal_mulai: ?string, tanggal_akhir: ?string}
     */
    public function validatePeriodInput(mixed $tanggalMulai, mixed $tanggalAkhir, bool $hasExplicitInput): array
    {
        return RekapPeriod::validatePeriodInput($tanggalMulai, $tanggalAkhir, $hasExplicitInput);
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
        return RekapPeriod::buildPeriodBoundaries($tanggalMulai, $tanggalAkhir, $storageTimezone);
    }

    /**
     * Menghitung persentase penyelesaian: (Selesai / Total) * 100%, maksimal 2 desimal.
     */
    public function calculateCompletionPercentage(int $selesai, int $total): ?float
    {
        return RekapStatistics::calculateCompletionPercentage($selesai, $total);
    }

    /**
     * Memformat persentase penyelesaian untuk tampilan (atau "—" jika total nol).
     */
    public function formatCompletionPercentage(int $selesai, int $total): string
    {
        return RekapStatistics::formatCompletionPercentage($selesai, $total);
    }

    /**
     * Membentuk label periode aktif dalam bahasa Indonesia (WIB).
     */
    public function formatActivePeriodLabel(string $tanggalMulai, string $tanggalAkhir): string
    {
        return RekapPeriod::formatActivePeriodLabel($tanggalMulai, $tanggalAkhir);
    }

    /**
     * Membangun Query Eloquent terfilter untuk rekap laporan periodik (PBI-37).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildBaseQuery(array $filters = [], ?string $storageTimezone = null): Builder
    {
        $query = LaporanKerusakan::query();

        RekapPeriod::applyPeriodFilter($query, $filters, $storageTimezone);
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
        $counts = RekapStatistics::aggregateStatusCounts($baseQuery);
        $lastPage = max(1, (int) ceil($counts['total'] / $perPage));

        $avgRating = 0.0;
        $laporanList = null;

        if ($page <= $lastPage) {
            $avgRating = RekapStatistics::calculateAverageRating($baseQuery);
            $laporanList = $this->applyPreviewProjection(clone $baseQuery, self::PREVIEW_COLUMNS)
                ->paginate($perPage, ['laporan_kerusakan.*'], 'page', $page)
                ->withQueryString();
        }

        return [
            'redirect_to_page' => $page > $lastPage ? $lastPage : null,
            'stats' => RekapStatistics::buildStatsSummary($counts, $avgRating),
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

        return RekapExportValidation::resolve($period, [
            'kategori_id' => $kategoriId,
            'kecamatan_id' => $kecamatanId,
            'format' => $format,
        ]);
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
        $queryFilters = \Illuminate\Support\Arr::only($filters, [
            'tanggal_mulai', 'tanggal_akhir', 'kategori_id', 'kecamatan_id',
        ]);

        $laporanList = $this->applyPreviewProjection($this->buildBaseQuery($queryFilters, $storageTimezone), self::EXPORT_COLUMNS)->get();
        $counts = RekapStatistics::countStatusesFromCollection($laporanList);
        $exportedAtWib = CarbonImmutable::now(self::WIB_TIMEZONE);

        return [
            'laporanList' => $laporanList,
            'stats' => RekapStatistics::buildStatsSummary($counts),
            'meta' => $this->exportMetadata($queryFilters, $exportedAtWib),
        ];
    }

    private function exportMetadata(array $filters, CarbonImmutable $exportedAtWib): array
    {
        $tanggalMulai = $filters['tanggal_mulai'];
        $tanggalAkhir = $filters['tanggal_akhir'];
        $kategoriId = $filters['kategori_id'] ?? null;
        $kecamatanId = $filters['kecamatan_id'] ?? null;

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'periode_label' => $this->formatActivePeriodLabel($tanggalMulai, $tanggalAkhir),
            'kategori_label' => $this->resolveMasterLabel(KategoriInfrastruktur::class, 'nama_kategori', $kategoriId, 'Semua Kategori', 'Kategori Tidak Dikenal'),
            'kecamatan_label' => $this->resolveMasterLabel(Kecamatan::class, 'nama_kecamatan', $kecamatanId, 'Semua Kecamatan', 'Kecamatan Tidak Dikenal'),
            'dasar_tanggal' => 'Berdasarkan tanggal pembuatan laporan (created_at) dalam WIB',
            'dasar_status' => 'Status merupakan kondisi terbaru saat data ekspor dibaca',
            'exported_at_wib' => $exportedAtWib,
            'exported_at_label' => $exportedAtWib->locale('id')->translatedFormat('d F Y, H:i:s').' WIB',
        ];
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

    private function resolveMasterLabel(string $modelClass, string $column, mixed $id, string $defaultLabel, string $fallbackLabel): string
    {
        if (empty($id)) {
            return $defaultLabel;
        }

        return $modelClass::query()->whereKey($id)->value($column) ?? $fallbackLabel;
    }
}

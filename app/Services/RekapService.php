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

    public const PER_PAGE = 20;

    /**
     * Format dokumen ekspor yang diizinkan pada PBI-38.
     *
     * @var list<string>
     */
    public const EXPORT_FORMATS = ['pdf', 'xlsx'];

    /**
     * Pemetaan status baku laporan yang masuk dalam rekapitulasi PBI-37 & PBI-38.
     *
     * @var list<string>
     */
    public const VALID_STATUSES = [
        'menunggu_verifikasi',
        'diproses',
        'selesai',
        'ditolak',
    ];

    /**
     * Label baku bahasa Indonesia untuk status laporan.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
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
     * @return array{
     *     valid: bool,
     *     errors: array<string, string>,
     *     tanggal_mulai: ?string,
     *     tanggal_akhir: ?string
     * }
     */
    public function validatePeriodInput(mixed $tanggalMulai, mixed $tanggalAkhir, bool $hasExplicitInput): array
    {
        if (! $hasExplicitInput) {
            $default = $this->getDefaultPeriod();

            return [
                'valid' => true,
                'errors' => [],
                'tanggal_mulai' => $default['tanggal_mulai'],
                'tanggal_akhir' => $default['tanggal_akhir'],
            ];
        }

        $startStr = is_string($tanggalMulai) ? trim($tanggalMulai) : '';
        $endStr = is_string($tanggalAkhir) ? trim($tanggalAkhir) : '';
        $errors = [];

        if ($startStr === '') {
            $errors['tanggal_mulai'] = 'Tanggal mulai wajib diisi.';
        } elseif (! $this->isValidCalendarDate($startStr)) {
            $errors['tanggal_mulai'] = 'Format atau nilai tanggal mulai tidak valid.';
        }

        if ($endStr === '') {
            $errors['tanggal_akhir'] = 'Tanggal akhir wajib diisi.';
        } elseif (! $this->isValidCalendarDate($endStr)) {
            $errors['tanggal_akhir'] = 'Format atau nilai tanggal akhir tidak valid.';
        }

        if ($errors === [] && $startStr > $endStr) {
            $errors['tanggal_mulai'] = 'Tanggal mulai tidak boleh melebihi tanggal akhir.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'tanggal_mulai' => $errors === [] ? $startStr : null,
            'tanggal_akhir' => $errors === [] ? $endStr : null,
        ];
    }

    /**
     * Membentuk batas waktu [batas_awal, batas_akhir_eksklusif) dalam WIB
     * dan mengonversinya ke zona waktu penyimpanan (default: config app.timezone).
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
    public function buildPeriodBoundaries(
        string $tanggalMulai,
        string $tanggalAkhir,
        ?string $storageTimezone = null
    ): array {
        $targetTimezone = $storageTimezone ?: config('app.timezone', 'UTC');

        $startWib = CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$tanggalMulai} 00:00:00", self::WIB_TIMEZONE);
        $endExclusiveWib = CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$tanggalAkhir} 00:00:00", self::WIB_TIMEZONE)->addDay();

        $startStorage = $startWib->setTimezone($targetTimezone);
        $endExclusiveStorage = $endExclusiveWib->setTimezone($targetTimezone);

        return [
            'start_wib' => $startWib,
            'end_exclusive_wib' => $endExclusiveWib,
            'start_storage' => $startStorage,
            'end_exclusive_storage' => $endExclusiveStorage,
            'start_sql' => $startStorage->format('Y-m-d H:i:s'),
            'end_exclusive_sql' => $endExclusiveStorage->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Menghitung persentase penyelesaian: (Selesai / Total) * 100%, maksimal 2 desimal.
     * Mengembalikan null jika total laporan 0.
     */
    public function calculateCompletionPercentage(int $selesai, int $total): ?float
    {
        if ($total <= 0) {
            return null;
        }

        return round(($selesai / $total) * 100, 2);
    }

    /**
     * Memformat persentase penyelesaian untuk tampilan (maksimal 2 angka desimal atau "—" jika total nol).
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
            return $start->translatedFormat('j F Y').' (WIB)';
        }

        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->translatedFormat('j').'–'.$end->translatedFormat('j F Y').' (WIB)';
        }

        return $start->translatedFormat('j F Y').' – '.$end->translatedFormat('j F Y').' (WIB)';
    }

    /**
     * Membangun Query Eloquent terfilter untuk rekap laporan periodik (PBI-37).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildBaseQuery(array $filters = [], ?string $storageTimezone = null): Builder
    {
        $query = LaporanKerusakan::query();

        // Filter rentang periode berdasarkan created_at (WIB -> storage timezone)
        if (! empty($filters['tanggal_mulai']) && ! empty($filters['tanggal_akhir'])) {
            $bounds = $this->buildPeriodBoundaries(
                (string) $filters['tanggal_mulai'],
                (string) $filters['tanggal_akhir'],
                $storageTimezone
            );
            $query->where('laporan_kerusakan.created_at', '>=', $bounds['start_sql'])
                ->where('laporan_kerusakan.created_at', '<', $bounds['end_exclusive_sql']);
        } elseif (! empty($filters['tanggal_mulai'])) {
            $targetTimezone = $storageTimezone ?: config('app.timezone', 'UTC');
            $startStorage = CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$filters['tanggal_mulai']} 00:00:00", self::WIB_TIMEZONE)
                ->setTimezone($targetTimezone)
                ->format('Y-m-d H:i:s');
            $query->where('laporan_kerusakan.created_at', '>=', $startStorage);
        } elseif (! empty($filters['tanggal_akhir'])) {
            $targetTimezone = $storageTimezone ?: config('app.timezone', 'UTC');
            $endExclusiveStorage = CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$filters['tanggal_akhir']} 00:00:00", self::WIB_TIMEZONE)
                ->addDay()
                ->setTimezone($targetTimezone)
                ->format('Y-m-d H:i:s');
            $query->where('laporan_kerusakan.created_at', '<', $endExclusiveStorage);
        }

        // Batasi pada kelompok status yang berlaku agar total = penjumlahan kelompok status (AC37-08, AC37-09)
        if (! empty($filters['status'])) {
            $query->where('laporan_kerusakan.status', $filters['status']);
        } else {
            $query->whereIn('laporan_kerusakan.status', self::VALID_STATUSES);
        }

        // Filter opsional tambahan (dipertahankan untuk kompatibilitas ekspor & filter lanjutan)
        if (! empty($filters['kecamatan_id'])) {
            $query->whereHas('kelurahan', function (Builder $q) use ($filters) {
                $q->where('kecamatan_id', $filters['kecamatan_id']);
            });
        }

        if (! empty($filters['kelurahan_id'])) {
            $query->where('laporan_kerusakan.kelurahan_id', $filters['kelurahan_id']);
        }

        if (! empty($filters['kategori_id'])) {
            $query->where('laporan_kerusakan.kategori_id', $filters['kategori_id']);
        }

        if (! empty($filters['prioritas'])) {
            $query->where('laporan_kerusakan.prioritas', $filters['prioritas']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('laporan_kerusakan.nomor_tiket', 'like', "%{$search}%")
                    ->orWhere('laporan_kerusakan.judul', 'like', "%{$search}%")
                    ->orWhere('laporan_kerusakan.deskripsi_kondisi', 'like', "%{$search}%")
                    ->orWhereHas('warga', function (Builder $w) use ($search) {
                        $w->where('name', 'like', "%{$search}%");
                    });
            });
        }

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
            ->with([
                'warga:id,name,email,phone',
                'kelurahan:id,kecamatan_id,nama_kelurahan',
                'kelurahan.kecamatan:id,nama_kecamatan',
                'kategori:id,nama_kategori',
                'disposisi:id,laporan_id,petugas_id,nomor_surat_tugas,status_penugasan',
                'disposisi.petugas:id,name',
                'umpanBalik:id,laporan_id,rating,komentar',
            ])
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc');
    }

    /**
     * Mengambil data rekap periodik (ringkasan + tabel terpaginasi) dalam satu pemuatan konsisten (AC37-20).
     * Tidak memuat kolom sensitif akun pengguna (AC37-24).
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     redirect_to_page: ?int,
     *     stats: array{
     *         total: int,
     *         menunggu: int,
     *         diproses: int,
     *         selesai: int,
     *         ditolak: int,
     *         persentase_penyelesaian: ?float,
     *         persentase_label: string,
     *         avg_rating: float
     *     },
     *     laporanList: ?LengthAwarePaginator,
     *     updatedAtWib: CarbonImmutable
     * }
     */
    public function getRekapData(
        array $filters = [],
        int $page = 1,
        int $perPage = self::PER_PAGE,
        ?string $storageTimezone = null
    ): array {
        $baseQuery = $this->buildBaseQuery($filters, $storageTimezone);

        // Hitung agregasi seluruh status dalam periode aktif (termasuk laporan dengan relasi hilang)
        $statusCounts = (clone $baseQuery)
            ->selectRaw('laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.status')
            ->pluck('aggregate', 'status');

        $menunggu = (int) ($statusCounts['menunggu_verifikasi'] ?? 0);
        $diproses = (int) ($statusCounts['diproses'] ?? 0);
        $selesai = (int) ($statusCounts['selesai'] ?? 0);
        $ditolak = (int) ($statusCounts['ditolak'] ?? 0);
        $total = $menunggu + $diproses + $selesai + $ditolak;

        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) {
            return [
                'redirect_to_page' => $lastPage,
                'stats' => [
                    'total' => $total,
                    'menunggu' => $menunggu,
                    'diproses' => $diproses,
                    'selesai' => $selesai,
                    'ditolak' => $ditolak,
                    'persentase_penyelesaian' => $this->calculateCompletionPercentage($selesai, $total),
                    'persentase_label' => $this->formatCompletionPercentage($selesai, $total),
                    'avg_rating' => 0.0,
                ],
                'laporanList' => null,
                'updatedAtWib' => CarbonImmutable::now(self::WIB_TIMEZONE),
            ];
        }

        // Hitung rata-rata rating kepuasan warga tanpa memuat data kredensial akun
        $filteredIdsQuery = (clone $baseQuery)->select('laporan_kerusakan.id');
        $avgRatingRaw = UmpanBalik::query()
            ->whereIn('laporan_id', $filteredIdsQuery)
            ->avg('rating');
        $avgRating = $avgRatingRaw !== null ? round((float) $avgRatingRaw, 1) : 0.0;

        // Ambil baris halaman aktif dengan urutan created_at DESC, id DESC dan kolom aman (AC37-13, AC37-24)
        $laporanList = (clone $baseQuery)
            ->select([
                'laporan_kerusakan.id',
                'laporan_kerusakan.nomor_tiket',
                'laporan_kerusakan.kategori_id',
                'laporan_kerusakan.kelurahan_id',
                'laporan_kerusakan.judul',
                'laporan_kerusakan.status',
                'laporan_kerusakan.prioritas',
                'laporan_kerusakan.created_at',
                'laporan_kerusakan.updated_at',
            ])
            ->with([
                'kategori:id,nama_kategori',
                'kelurahan:id,kecamatan_id,nama_kelurahan',
                'kelurahan.kecamatan:id,nama_kecamatan',
            ])
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc')
            ->paginate($perPage, ['laporan_kerusakan.*'], 'page', $page)
            ->withQueryString();

        return [
            'redirect_to_page' => null,
            'stats' => [
                'total' => $total,
                'menunggu' => $menunggu,
                'diproses' => $diproses,
                'selesai' => $selesai,
                'ditolak' => $ditolak,
                'persentase_penyelesaian' => $this->calculateCompletionPercentage($selesai, $total),
                'persentase_label' => $this->formatCompletionPercentage($selesai, $total),
                'avg_rating' => $avgRating,
            ],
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
            ->select([
                'id',
                'nomor_tiket',
                'kelurahan_id',
                'kategori_id',
                'judul',
                'deskripsi_kondisi',
                'latitude',
                'longitude',
                'foto_bukti_sebelum',
                'foto_bukti_sesudah',
                'status',
                'prioritas',
                'alasan_penolakan',
                'catatan_perbaikan',
                'selesai_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'kategori:id,nama_kategori',
                'kelurahan:id,kecamatan_id,nama_kelurahan',
                'kelurahan.kecamatan:id,nama_kecamatan',
                'riwayatStatus:id,laporan_id,user_id,status,keterangan,created_at',
                'riwayatStatus.user:id,name,role',
                'disposisi:id,laporan_id,petugas_id,nomor_surat_tugas,status_penugasan,tanggal_disposisi,tenggat_waktu',
                'disposisi.petugas:id,name',
                'umpanBalik:id,laporan_id,rating,kecepatan_penanganan,kualitas_perbaikan,komentar,created_at',
            ])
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
        $rekapData = $this->getRekapData($filters, 1, self::PER_PAGE);

        return $rekapData['stats'];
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
     * ID kategori/kecamatan yang tidak tersedia ditolak tanpa diubah menjadi Semua.
     *
     * @return array{
     *     valid: bool,
     *     errors: array<string, string>,
     *     params: array{
     *         tanggal_mulai: ?string,
     *         tanggal_akhir: ?string,
     *         kategori_id: ?int,
     *         kecamatan_id: ?int,
     *         format: ?string
     *     }
     * }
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

        $resolvedKategoriId = null;
        $kategoriRaw = is_scalar($kategoriId) ? trim((string) $kategoriId) : '';
        if ($kategoriId !== null && $kategoriRaw !== '') {
            if (! is_scalar($kategoriId) || ! preg_match('/^[1-9]\d*$/', $kategoriRaw)) {
                $errors['kategori_id'] = 'Kategori infrastruktur tidak tersedia atau tidak valid.';
            } else {
                $candidateId = (int) $kategoriRaw;
                if (! KategoriInfrastruktur::query()->whereKey($candidateId)->exists()) {
                    $errors['kategori_id'] = 'Kategori infrastruktur yang dipilih tidak tersedia.';
                } else {
                    $resolvedKategoriId = $candidateId;
                }
            }
        }

        $resolvedKecamatanId = null;
        $kecamatanRaw = is_scalar($kecamatanId) ? trim((string) $kecamatanId) : '';
        if ($kecamatanId !== null && $kecamatanRaw !== '') {
            if (! is_scalar($kecamatanId) || ! preg_match('/^[1-9]\d*$/', $kecamatanRaw)) {
                $errors['kecamatan_id'] = 'Kecamatan tidak tersedia atau tidak valid.';
            } else {
                $candidateId = (int) $kecamatanRaw;
                if (! Kecamatan::query()->whereKey($candidateId)->exists()) {
                    $errors['kecamatan_id'] = 'Kecamatan yang dipilih tidak tersedia.';
                } else {
                    $resolvedKecamatanId = $candidateId;
                }
            }
        }

        $resolvedFormat = null;
        $formatRaw = is_scalar($format) ? strtolower(trim((string) $format)) : '';
        if ($formatRaw === '') {
            $errors['format'] = 'Format ekspor wajib dipilih (PDF atau XLSX).';
        } elseif (! in_array($formatRaw, self::EXPORT_FORMATS, true)) {
            $errors['format'] = 'Format ekspor tidak didukung. Pilih PDF atau XLSX.';
        } else {
            $resolvedFormat = $formatRaw;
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
     * Mengambil himpunan data ekspor lintas halaman dan ringkasan konsisten dalam satu proses baca (AC38-07..AC38-12, AC38-21, AC38-27).
     * Tidak memuat kolom sensitif (password, hash, email, telepon, identitas pelapor).
     *
     * @param  array{
     *     tanggal_mulai: string,
     *     tanggal_akhir: string,
     *     kategori_id?: ?int,
     *     kecamatan_id?: ?int
     * }  $filters
     * @return array{
     *     laporanList: Collection<int, LaporanKerusakan>,
     *     stats: array{
     *         total: int,
     *         menunggu: int,
     *         diproses: int,
     *         selesai: int,
     *         ditolak: int,
     *         persentase_penyelesaian: ?float,
     *         persentase_label: string
     *     },
     *     meta: array{
     *         tanggal_mulai: string,
     *         tanggal_akhir: string,
     *         periode_label: string,
     *         kategori_label: string,
     *         kecamatan_label: string,
     *         dasar_tanggal: string,
     *         dasar_status: string,
     *         exported_at_wib: CarbonImmutable,
     *         exported_at_label: string
     *     }
     * }
     */
    public function getExportSnapshot(array $filters, ?string $storageTimezone = null): array
    {
        $queryFilters = [
            'tanggal_mulai' => $filters['tanggal_mulai'],
            'tanggal_akhir' => $filters['tanggal_akhir'],
            'kategori_id' => $filters['kategori_id'] ?? null,
            'kecamatan_id' => $filters['kecamatan_id'] ?? null,
        ];

        $laporanList = $this->buildBaseQuery($queryFilters, $storageTimezone)
            ->select([
                'laporan_kerusakan.id',
                'laporan_kerusakan.nomor_tiket',
                'laporan_kerusakan.kategori_id',
                'laporan_kerusakan.kelurahan_id',
                'laporan_kerusakan.judul',
                'laporan_kerusakan.status',
                'laporan_kerusakan.created_at',
            ])
            ->with([
                'kategori:id,nama_kategori',
                'kelurahan:id,kecamatan_id,nama_kelurahan',
                'kelurahan.kecamatan:id,nama_kecamatan',
            ])
            ->orderBy('laporan_kerusakan.created_at', 'desc')
            ->orderBy('laporan_kerusakan.id', 'desc')
            ->get();

        $menunggu = $laporanList->where('status', 'menunggu_verifikasi')->count();
        $diproses = $laporanList->where('status', 'diproses')->count();
        $selesai = $laporanList->where('status', 'selesai')->count();
        $ditolak = $laporanList->where('status', 'ditolak')->count();
        $total = $menunggu + $diproses + $selesai + $ditolak;

        $kategoriLabel = 'Semua Kategori';
        if (! empty($queryFilters['kategori_id'])) {
            $kategoriLabel = KategoriInfrastruktur::query()
                ->whereKey($queryFilters['kategori_id'])
                ->value('nama_kategori') ?? 'Kategori Tidak Dikenal';
        }

        $kecamatanLabel = 'Semua Kecamatan';
        if (! empty($queryFilters['kecamatan_id'])) {
            $kecamatanLabel = Kecamatan::query()
                ->whereKey($queryFilters['kecamatan_id'])
                ->value('nama_kecamatan') ?? 'Kecamatan Tidak Dikenal';
        }

        $exportedAtWib = CarbonImmutable::now(self::WIB_TIMEZONE);

        return [
            'laporanList' => $laporanList,
            'stats' => [
                'total' => $total,
                'menunggu' => $menunggu,
                'diproses' => $diproses,
                'selesai' => $selesai,
                'ditolak' => $ditolak,
                'persentase_penyelesaian' => $this->calculateCompletionPercentage($selesai, $total),
                'persentase_label' => $this->formatCompletionPercentage($selesai, $total),
            ],
            'meta' => [
                'tanggal_mulai' => $queryFilters['tanggal_mulai'],
                'tanggal_akhir' => $queryFilters['tanggal_akhir'],
                'periode_label' => $this->formatActivePeriodLabel(
                    $queryFilters['tanggal_mulai'],
                    $queryFilters['tanggal_akhir']
                ),
                'kategori_label' => $kategoriLabel,
                'kecamatan_label' => $kecamatanLabel,
                'dasar_tanggal' => 'Berdasarkan tanggal pembuatan laporan (created_at) dalam WIB',
                'dasar_status' => 'Status merupakan kondisi terbaru saat data ekspor dibaca',
                'exported_at_wib' => $exportedAtWib,
                'exported_at_label' => $exportedAtWib->locale('id')->translatedFormat('d F Y, H:i:s').' WIB',
            ],
        ];
    }
}

<?php

namespace App\Support\Rekap;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class RekapPeriodHelper
{
    private const WIB_TIMEZONE = RekapService::WIB_TIMEZONE;

    private const SQL_DATETIME_FORMAT = 'Y-m-d H:i:s';

    private const ID_FULL_DATE_FORMAT = 'j F Y';

    private const WIB_SUFFIX = ' (WIB)';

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
            'start_sql' => $startStorage->format(self::SQL_DATETIME_FORMAT),
            'end_exclusive_sql' => $endExclusiveStorage->format(self::SQL_DATETIME_FORMAT),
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
            return $start->translatedFormat(self::ID_FULL_DATE_FORMAT).self::WIB_SUFFIX;
        }
        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->translatedFormat('j').'–'.$end->translatedFormat(self::ID_FULL_DATE_FORMAT).self::WIB_SUFFIX;
        }

        return $start->translatedFormat(self::ID_FULL_DATE_FORMAT).' – '.$end->translatedFormat(self::ID_FULL_DATE_FORMAT).self::WIB_SUFFIX;
    }

    /**
     * Memvalidasi parameter permintaan ekspor laporan periodik (PBI-38).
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

    public function resolveStorageTimezone(?string $storageTimezone): string
    {
        return $storageTimezone ?: config('app.timezone', 'UTC');
    }

    public function toStorageSqlBoundary(string $date, bool $endExclusive, string $targetTimezone): string
    {
        $wib = $this->parseWibStartOfDay($date);
        $adjusted = $endExclusive ? $wib->addDay() : $wib;

        return $adjusted->setTimezone($targetTimezone)->format(self::SQL_DATETIME_FORMAT);
    }

    public function resolveMasterLabel(string $modelClass, string $column, mixed $id, string $defaultLabel, string $fallbackLabel): string
    {
        if (empty($id)) {
            return $defaultLabel;
        }

        return $modelClass::query()->whereKey($id)->value($column) ?? $fallbackLabel;
    }

    private function parseWibStartOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(self::SQL_DATETIME_FORMAT, "{$date} 00:00:00", self::WIB_TIMEZONE);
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
            return [$value, 'Format atau nilai '.strtolower($label).' tidak valid.'];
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
        if (! in_array($formatRaw, RekapService::EXPORT_FORMATS, true)) {
            return [null, 'Format ekspor tidak didukung. Pilih PDF atau XLSX.'];
        }

        return [$formatRaw, null];
    }
}


<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

final class RekapPeriod
{
    public const WIB_TIMEZONE = 'Asia/Jakarta';

    /**
     * Menentukan periode default: tanggal 1 bulan berjalan s.d. hari ini dalam WIB.
     *
     * @return array{tanggal_mulai: string, tanggal_akhir: string}
     */
    public static function getDefaultPeriod(?CarbonInterface $referenceTime = null): array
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
    public static function isValidCalendarDate(?string $value): bool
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
    public static function validatePeriodInput(mixed $tanggalMulai, mixed $tanggalAkhir, bool $hasExplicitInput): array
    {
        if (! $hasExplicitInput) {
            $default = self::getDefaultPeriod();

            return ['valid' => true, 'errors' => [], ...$default];
        }

        [$startStr, $startError] = self::validateDateField($tanggalMulai, 'Tanggal mulai');
        [$endStr, $endError] = self::validateDateField($tanggalAkhir, 'Tanggal akhir');

        $errors = array_filter([
            'tanggal_mulai' => $startError,
            'tanggal_akhir' => $endError,
        ], static fn ($error) => $error !== null);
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
    public static function buildPeriodBoundaries(string $tanggalMulai, string $tanggalAkhir, ?string $storageTimezone = null): array
    {
        $targetTimezone = self::resolveStorageTimezone($storageTimezone);
        $startWib = self::parseWibStartOfDay($tanggalMulai);
        $endExclusiveWib = self::parseWibStartOfDay($tanggalAkhir)->addDay();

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
     * Membentuk label periode aktif dalam bahasa Indonesia (WIB).
     */
    public static function formatActivePeriodLabel(string $tanggalMulai, string $tanggalAkhir): string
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
     * @return array{0: string, 1: ?string}
     */
    private static function validateDateField(mixed $raw, string $label): array
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            return [$value, "{$label} wajib diisi."];
        }
        if (! self::isValidCalendarDate($value)) {
            return [$value, "Format atau nilai ".strtolower($label)." tidak valid."];
        }

        return [$value, null];
    }

    private static function resolveStorageTimezone(?string $storageTimezone): string
    {
        return $storageTimezone ?: config('app.timezone', 'UTC');
    }

    private static function parseWibStartOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$date} 00:00:00", self::WIB_TIMEZONE);
    }

    private static function toStorageSqlBoundary(string $date, bool $endExclusive, string $targetTimezone): string
    {
        $wib = self::parseWibStartOfDay($date);
        $adjusted = $endExclusive ? $wib->addDay() : $wib;

        return $adjusted->setTimezone($targetTimezone)->format('Y-m-d H:i:s');
    }

    public static function applyPeriodFilter(Builder $query, array $filters, ?string $storageTimezone): void
    {
        $mulai = $filters['tanggal_mulai'] ?? null;
        $akhir = $filters['tanggal_akhir'] ?? null;

        if (! empty($mulai) && ! empty($akhir)) {
            $bounds = self::buildPeriodBoundaries((string) $mulai, (string) $akhir, $storageTimezone);
            $query->where('laporan_kerusakan.created_at', '>=', $bounds['start_sql'])
                ->where('laporan_kerusakan.created_at', '<', $bounds['end_exclusive_sql']);

            return;
        }

        $targetTimezone = self::resolveStorageTimezone($storageTimezone);
        if (! empty($mulai)) {
            $query->where('laporan_kerusakan.created_at', '>=', self::toStorageSqlBoundary((string) $mulai, false, $targetTimezone));
        } elseif (! empty($akhir)) {
            $query->where('laporan_kerusakan.created_at', '<', self::toStorageSqlBoundary((string) $akhir, true, $targetTimezone));
        }
    }
}

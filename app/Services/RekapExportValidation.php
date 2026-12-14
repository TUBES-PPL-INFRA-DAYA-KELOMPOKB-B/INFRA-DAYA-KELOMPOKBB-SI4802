<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;

final class RekapExportValidation
{
    public const EXPORT_FORMATS = ['pdf', 'xlsx'];

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private static function validateMasterIdFilter(mixed $rawId, string $modelClass, string $label): array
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
    private static function validateExportFormat(mixed $format): array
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

    public static function resolve(array $period, array $selection): array
    {
        ['kategori_id' => $kategoriId, 'kecamatan_id' => $kecamatanId, 'format' => $format] = $selection;
        [$resolvedKategoriId, $kategoriError] = self::validateMasterIdFilter($kategoriId, KategoriInfrastruktur::class, 'Kategori infrastruktur');
        [$resolvedKecamatanId, $kecamatanError] = self::validateMasterIdFilter($kecamatanId, Kecamatan::class, 'Kecamatan');
        [$resolvedFormat, $formatError] = self::validateExportFormat($format);

        $errors = array_replace($period['errors'], array_filter([
            'kategori_id' => $kategoriError,
            'kecamatan_id' => $kecamatanError,
            'format' => $formatError,
        ], static fn ($error) => $error !== null));

        $params = \Illuminate\Support\Arr::only($period, ['tanggal_mulai', 'tanggal_akhir']);
        $params['kategori_id'] = $resolvedKategoriId;
        $params['kecamatan_id'] = $resolvedKecamatanId;
        $params['format'] = $resolvedFormat;

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'params' => $params,
        ];
    }
}

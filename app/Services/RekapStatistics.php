<?php

namespace App\Services;

use App\Models\UmpanBalik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class RekapStatistics
{
    /**
     * Menghitung persentase penyelesaian: (Selesai / Total) * 100%, maksimal 2 desimal.
     */
    public static function calculateCompletionPercentage(int $selesai, int $total): ?float
    {
        return $total <= 0 ? null : round(($selesai / $total) * 100, 2);
    }

    /**
     * Memformat persentase penyelesaian untuk tampilan (atau "—" jika total nol).
     */
    public static function formatCompletionPercentage(int $selesai, int $total): string
    {
        $percentage = self::calculateCompletionPercentage($selesai, $total);
        if ($percentage === null) {
            return '—';
        }

        $formatted = rtrim(rtrim(number_format($percentage, 2, ',', '.'), '0'), ',');

        return "{$formatted}%";
    }

    /**
     * @return array{total: int, menunggu: int, diproses: int, selesai: int, ditolak: int}
     */
    public static function aggregateStatusCounts(Builder $baseQuery): array
    {
        $statusCounts = (clone $baseQuery)
            ->selectRaw('laporan_kerusakan.status, COUNT(*) as aggregate')
            ->groupBy('laporan_kerusakan.status')
            ->pluck('aggregate', 'status');

        return self::mapStatusCounts($statusCounts);
    }

    public static function countStatusesFromCollection(Collection $laporanList): array
    {
        return self::mapStatusCounts($laporanList->toBase()->countBy('status'));
    }

    private static function mapStatusCounts(Collection $counts): array
    {
        $menunggu = (int) ($counts['menunggu_verifikasi'] ?? 0);
        $diproses = (int) ($counts['diproses'] ?? 0);
        $selesai = (int) ($counts['selesai'] ?? 0);
        $ditolak = (int) ($counts['ditolak'] ?? 0);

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
    public static function buildStatsSummary(array $counts, ?float $avgRating = null): array
    {
        $stats = [
            ...$counts,
            'persentase_penyelesaian' => self::calculateCompletionPercentage($counts['selesai'], $counts['total']),
            'persentase_label' => self::formatCompletionPercentage($counts['selesai'], $counts['total']),
        ];

        if ($avgRating !== null) {
            $stats['avg_rating'] = $avgRating;
        }

        return $stats;
    }

    public static function calculateAverageRating(Builder $baseQuery): float
    {
        $filteredIdsQuery = (clone $baseQuery)->select('laporan_kerusakan.id');
        $avgRatingRaw = UmpanBalik::query()->whereIn('laporan_id', $filteredIdsQuery)->avg('rating');

        return $avgRatingRaw !== null ? round((float) $avgRatingRaw, 1) : 0.0;
    }
}

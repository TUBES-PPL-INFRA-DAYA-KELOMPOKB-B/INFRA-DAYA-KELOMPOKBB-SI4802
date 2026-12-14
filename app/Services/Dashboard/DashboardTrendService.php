<?php

namespace App\Services\Dashboard;

use App\Models\LaporanKerusakan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardTrendService
{
    private const PERIODE_LABELS = [
        'harian' => 'Harian',
        'mingguan' => 'Mingguan',
        'bulanan' => 'Bulanan',
        'tahunan' => 'Tahunan',
    ];

    private const MONTH_NAMES_ID = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
    ];

    private const GROUP_EXPRESSIONS = [
        'sqlite' => [
            'harian' => "strftime('%Y-%m-%d', created_at)",
            'mingguan' => "strftime('%Y-%m', created_at) || '-W' || (((CAST(strftime('%d', created_at) AS INTEGER) - 1) / 7) + 1)",
            'bulanan' => "strftime('%Y-%m', created_at)",
            'tahunan' => "strftime('%Y', created_at)",
        ],
        'pgsql' => [
            'harian' => "TO_CHAR(created_at, 'YYYY-MM-DD')",
            'mingguan' => "TO_CHAR(created_at, 'YYYY-MM') || '-W' || (FLOOR((EXTRACT(DAY FROM created_at) - 1) / 7) + 1)::int",
            'bulanan' => "TO_CHAR(created_at, 'YYYY-MM')",
            'tahunan' => "TO_CHAR(created_at, 'YYYY')",
        ],
        'mysql' => [
            'harian' => "DATE_FORMAT(created_at, '%Y-%m-%d')",
            'mingguan' => "CONCAT(DATE_FORMAT(created_at, '%Y-%m'), '-W', FLOOR((DAY(created_at) - 1) / 7) + 1)",
            'bulanan' => "DATE_FORMAT(created_at, '%Y-%m')",
            'tahunan' => "DATE_FORMAT(created_at, '%Y')",
        ],
    ];

    /**
     * PBI-34: Ambil data grafik tren laporan kerusakan berdasarkan periode
     * (harian, mingguan, bulanan, tahunan) dan rentang tanggal (berdasarkan created_at).
     *
     * @return array<string, mixed>
     */
    public function getTrendChartData(
        string $periode = 'bulanan',
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null
    ): array {
        $normalized = isset(self::PERIODE_LABELS[$periode]) ? $periode : 'bulanan';
        [$start, $end] = DashboardFilterValidator::parseDateRange($tanggalMulai, $tanggalAkhir);

        $rows = $this->queryGroupedRows($normalized, $start, $end);
        $totalLaporan = (int) $rows->sum('total_masuk');
        $items = $totalLaporan > 0 ? $this->buildItems($normalized, $rows, $start, $end) : [];

        return [
            'periode' => $normalized,
            'periode_label' => self::PERIODE_LABELS[$normalized],
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'labels' => array_column($items, 'label'),
            'masuk' => array_column($items, 'jumlah'),
            'selesai' => array_column($items, 'selesai'),
            'total_laporan' => $totalLaporan,
            'total_selesai' => (int) $rows->sum('total_selesai'),
            'is_empty' => $totalLaporan === 0,
            'items' => $items,
        ];
    }

    private function queryGroupedRows(string $periode, ?Carbon $start, ?Carbon $end): Collection
    {
        $driverMap = self::GROUP_EXPRESSIONS[DB::getDriverName()] ?? self::GROUP_EXPRESSIONS['mysql'];
        $groupExpr = $driverMap[$periode];

        return LaporanKerusakan::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->selectRaw("{$groupExpr} as period_key")
            ->selectRaw('COUNT(id) as total_masuk')
            ->selectRaw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as total_selesai")
            ->groupByRaw($groupExpr)
            ->orderByRaw("{$groupExpr} ASC")
            ->get();
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function buildItems(string $periode, Collection $rows, ?Carbon $start, ?Carbon $end): array
    {
        if ($periode === 'harian' && $start !== null && $end !== null && $start->diffInDays($end) <= 62) {
            return $this->buildDailyItems($rows, $start, $end);
        }

        return $rows->map(fn (object $row): array => $this->makeItem(
            $periode,
            (string) $row->period_key,
            (int) $row->total_masuk,
            (int) $row->total_selesai
        ))->all();
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function buildDailyItems(Collection $rows, Carbon $start, Carbon $end): array
    {
        $indexed = $rows->keyBy('period_key');
        $items = [];

        foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $date) {
            $key = $date->format('Y-m-d');
            $row = $indexed->get($key);
            $items[] = $this->makeItem('harian', $key, (int) ($row->total_masuk ?? 0), (int) ($row->total_selesai ?? 0));
        }

        return $items;
    }

    /**
     * @return array{key: string, label: string, jumlah: int, selesai: int}
     */
    private function makeItem(string $periode, string $key, int $masuk, int $selesai): array
    {
        return [
            'key' => $key,
            'label' => $this->formatPeriodLabel($periode, $key),
            'jumlah' => $masuk,
            'selesai' => $selesai,
        ];
    }

    private function formatPeriodLabel(string $periode, string $key): string
    {
        $parts = explode('-', $key);
        $year = $parts[0] ?? $key;
        $month = self::MONTH_NAMES_ID[$parts[1] ?? ''] ?? ($parts[1] ?? '');

        return match ($periode) {
            'harian' => isset($parts[2]) ? ((int) $parts[2])." {$month} {$year}" : $key,
            'mingguan' => isset($parts[2]) ? 'Minggu ke-'.ltrim($parts[2], 'W')." ({$month} {$year})" : $key,
            'bulanan' => isset($parts[1]) ? "{$month} {$year}" : $key,
            default => $key,
        };
    }
}

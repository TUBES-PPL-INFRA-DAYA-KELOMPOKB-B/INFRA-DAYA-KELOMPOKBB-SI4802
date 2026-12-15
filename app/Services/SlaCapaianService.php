<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SlaCapaianService
{
    private const DEFAULT_PERIODE = '30_hari';

    private const DISPLAY_DATE_FORMAT = 'd M Y';

    private const SLA_STANDAR_ALIAS = 'sla_standar as ss';

    private const NO_DATA_LABEL = 'Tidak ada data';

    /**
     * Selesaikan parameter filter periode berdasarkan laporan_kerusakan.created_at (KF-31.4).
     * Pilihan: 7_hari, 30_hari (default), bulan_ini, kustom.
     *
     * @return array{
     *     periode: string,
     *     tanggal_mulai: string,
     *     tanggal_akhir: string,
     *     start: Carbon,
     *     end: Carbon,
     *     label: string
     * }
     */
    public function resolvePeriode(
        ?string $periode = null,
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null
    ): array {
        $periodeKey = $periode ?: self::DEFAULT_PERIODE;

        if ($periodeKey === '7_hari') {
            $start = now()->subDays(6)->startOfDay();
            $end = now()->endOfDay();
            $label = '7 Hari Terakhir ('.$start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT).')';
        } elseif ($periodeKey === 'bulan_ini') {
            $start = now()->startOfMonth()->startOfDay();
            $end = now()->endOfMonth()->endOfDay();
            $label = 'Bulan Ini ('.$start->translatedFormat('F Y').')';
        } elseif ($periodeKey === 'kustom' && ! empty($tanggalMulai) && ! empty($tanggalAkhir)) {
            $start = Carbon::parse($tanggalMulai)->startOfDay();
            $end = Carbon::parse($tanggalAkhir)->endOfDay();

            if ($start->gt($end)) {
                [$start, $end] = [(clone $end)->startOfDay(), (clone $start)->endOfDay()];
            }

            $label = $start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT);
        } else {
            $periodeKey = self::DEFAULT_PERIODE;
            $start = now()->subDays(29)->startOfDay();
            $end = now()->endOfDay();
            $label = '30 Hari Terakhir ('.$start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT).')';
        }

        return [
            'periode' => $periodeKey,
            'tanggal_mulai' => $start->toDateString(),
            'tanggal_akhir' => $end->toDateString(),
            'start' => $start,
            'end' => $end,
            'label' => $label,
        ];
    }

    /**
     * Hitung seluruh metrik capaian SLA (PBI-31) sesuai PRD Bagian 6 & 7.2.
     *
     * Definisi PRD Bagian 6:
     * - Laporan terukur: status IN ('diproses', 'selesai') dalam rentang created_at.
     *   Laporan 'menunggu_verifikasi', 'ditolak', dan 'dibatalkan' tidak dihitung.
     * - Waktu respons: disposisi_penugasan.tanggal_disposisi - laporan_kerusakan.created_at (jam kalender).
     * - Waktu penyelesaian: hasil_perbaikan.tanggal_selesai - laporan_kerusakan.created_at (jam kalender).
     * - Memenuhi SLA: waktu aktual <= target kategori pada tabel sla_standar.
     * - Capaian SLA (%): memenuhi / terukur * 100. Jika terukur = 0 -> "Tidak ada data".
     *
     * Dioptimasi menggunakan 2 query SQL terindeks agar waktu muat << 3 detik (NFR-01).
     *
     * @return array<string, mixed>
     */
    public function getCapaianSlaData(Carbon $start, Carbon $end, ?array $periodeMeta = null): array
    {
        $kategoriMap = $this->initKategoriSlaMap();
        $laporanRows = $this->fetchTerukurLaporanRows($start, $end);
        $summary = $this->aggregateSlaMetrics($laporanRows, $kategoriMap);

        $totalTerukur = $summary['total_terukur'];
        $hasData = $totalTerukur > 0;
        $capaianSelesaiPersen = $hasData ? round(($summary['memenuhi_selesai'] / $totalTerukur) * 100, 1) : null;
        $capaianResponPersen = $hasData ? round(($summary['memenuhi_respon'] / $totalTerukur) * 100, 1) : null;

        ['charts' => $charts, 'kategoriDetail' => $kategoriDetail] = $this->buildKategoriChartAndDetail($kategoriMap, $summary);

        return [
            'periode' => [
                'key' => $periodeMeta['periode'] ?? self::DEFAULT_PERIODE,
                'tanggal_mulai' => $start->toDateString(),
                'tanggal_akhir' => $end->toDateString(),
                'label' => $periodeMeta['label'] ?? ($start->translatedFormat(self::DISPLAY_DATE_FORMAT).' – '.$end->translatedFormat(self::DISPLAY_DATE_FORMAT)),
            ],
            'ringkasan' => [
                'has_data' => $hasData,
                'total_terukur' => $totalTerukur,
                'memenuhi_sla' => $summary['memenuhi_selesai'],
                'melewati_sla' => $summary['melewati_selesai'],
                'capaian_persen' => $capaianSelesaiPersen,
                'capaian_label' => $capaianSelesaiPersen !== null ? $this->formatPersen($capaianSelesaiPersen) : self::NO_DATA_LABEL,
                'memenuhi_respon' => $summary['memenuhi_respon'],
                'melewati_respon' => $summary['melewati_respon'],
                'capaian_respon_persen' => $capaianResponPersen,
                'capaian_respon_label' => $capaianResponPersen !== null ? $this->formatPersen($capaianResponPersen) : self::NO_DATA_LABEL,
                'rata_rata_respon_jam' => $summary['count_durasi_respon'] > 0
                    ? round($summary['total_durasi_respon_jam'] / $summary['count_durasi_respon'], 1)
                    : 0.0,
                'rata_rata_selesai_jam' => $summary['count_durasi_selesai'] > 0
                    ? round($summary['total_durasi_selesai_jam'] / $summary['count_durasi_selesai'], 1)
                    : 0.0,
            ],
            'charts' => $charts,
            'kategori_detail' => $kategoriDetail,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function initKategoriSlaMap(): array
    {
        $kategoriRows = KategoriInfrastruktur::query()
            ->leftJoin(self::SLA_STANDAR_ALIAS, 'kategori_infrastruktur.id', '=', 'ss.kategori_id')
            ->select([
                'kategori_infrastruktur.id',
                'kategori_infrastruktur.nama_kategori',
                DB::raw('COALESCE(ss.target_respon_jam, '.SlaStandar::DEFAULT_TARGET_RESPON_JAM.') as target_respon_jam'),
                DB::raw('COALESCE(ss.target_selesai_jam, '.SlaStandar::DEFAULT_TARGET_SELESAI_JAM.') as target_selesai_jam'),
            ])
            ->orderBy('kategori_infrastruktur.nama_kategori')
            ->get();

        $kategoriMap = [];
        foreach ($kategoriRows as $kat) {
            $kategoriMap[$kat->id] = [
                'id' => (int) $kat->id,
                'nama_kategori' => $kat->nama_kategori,
                'target_respon_jam' => (int) $kat->target_respon_jam,
                'target_selesai_jam' => (int) $kat->target_selesai_jam,
                'total_terukur' => 0,
                'memenuhi_respon' => 0,
                'melewati_respon' => 0,
                'memenuhi_selesai' => 0,
                'melewati_selesai' => 0,
            ];
        }

        return $kategoriMap;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    protected function fetchTerukurLaporanRows(Carbon $start, Carbon $end)
    {
        return DB::table('laporan_kerusakan as l')
            ->leftJoin('disposisi_penugasan as dp', 'l.id', '=', 'dp.laporan_id')
            ->leftJoin('hasil_perbaikan as hp', 'dp.id', '=', 'hp.disposisi_id')
            ->leftJoin(self::SLA_STANDAR_ALIAS, 'l.kategori_id', '=', 'ss.kategori_id')
            ->select([
                'l.id',
                'l.kategori_id',
                'l.status',
                'l.created_at',
                'l.selesai_at as laporan_selesai_at',
                'dp.tanggal_disposisi',
                'dp.tanggal_selesai as disposisi_tanggal_selesai',
                'hp.tanggal_selesai as hasil_tanggal_selesai',
                DB::raw('COALESCE(ss.target_respon_jam, '.SlaStandar::DEFAULT_TARGET_RESPON_JAM.') as target_respon_jam'),
                DB::raw('COALESCE(ss.target_selesai_jam, '.SlaStandar::DEFAULT_TARGET_SELESAI_JAM.') as target_selesai_jam'),
            ])
            ->whereIn('l.status', ['diproses', 'selesai'])
            ->whereBetween('l.created_at', [$start, $end])
            ->get();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $laporanRows
     * @param  array<int, array<string, mixed>>  $kategoriMap
     * @return array<string, int|float>
     */
    protected function aggregateSlaMetrics($laporanRows, array &$kategoriMap): array
    {
        $summary = [
            'total_terukur' => 0,
            'memenuhi_respon' => 0,
            'melewati_respon' => 0,
            'memenuhi_selesai' => 0,
            'melewati_selesai' => 0,
            'total_durasi_respon_jam' => 0.0,
            'count_durasi_respon' => 0,
            'total_durasi_selesai_jam' => 0.0,
            'count_durasi_selesai' => 0,
        ];

        foreach ($laporanRows as $row) {
            $summary['total_terukur']++;
            $createdAt = Carbon::parse($row->created_at);

            $respon = $this->evaluasiResponSla($row, $createdAt);
            if ($respon['durasi_jam'] !== null) {
                $summary['total_durasi_respon_jam'] += $respon['durasi_jam'];
                $summary['count_durasi_respon']++;
            }
            $summary[$respon['met'] ? 'memenuhi_respon' : 'melewati_respon']++;

            $selesai = $this->evaluasiSelesaiSla($row, $createdAt);
            if ($selesai['durasi_jam'] !== null) {
                $summary['total_durasi_selesai_jam'] += $selesai['durasi_jam'];
                $summary['count_durasi_selesai']++;
            }
            $summary[$selesai['met'] ? 'memenuhi_selesai' : 'melewati_selesai']++;

            if (isset($kategoriMap[$row->kategori_id])) {
                $kategoriMap[$row->kategori_id]['total_terukur']++;
                $kategoriMap[$row->kategori_id][$respon['met'] ? 'memenuhi_respon' : 'melewati_respon']++;
                $kategoriMap[$row->kategori_id][$selesai['met'] ? 'memenuhi_selesai' : 'melewati_selesai']++;
            }
        }

        return $summary;
    }

    /**
     * @return array{met: bool, durasi_jam: ?float}
     */
    protected function evaluasiResponSla(object $row, Carbon $createdAt): array
    {
        if ($row->tanggal_disposisi === null) {
            return ['met' => false, 'durasi_jam' => null];
        }

        $targetResponDetik = ((int) $row->target_respon_jam) * 3600;
        $responDetik = max(0, $createdAt->diffInSeconds(Carbon::parse($row->tanggal_disposisi), false));

        return [
            'met' => $responDetik <= $targetResponDetik,
            'durasi_jam' => $responDetik / 3600,
        ];
    }

    /**
     * @return array{met: bool, durasi_jam: ?float}
     */
    protected function evaluasiSelesaiSla(object $row, Carbon $createdAt): array
    {
        $tanggalSelesaiRaw = $row->hasil_tanggal_selesai
            ?? $row->laporan_selesai_at
            ?? $row->disposisi_tanggal_selesai;

        if ($row->status !== 'selesai' || $tanggalSelesaiRaw === null) {
            return ['met' => false, 'durasi_jam' => null];
        }

        $targetSelesaiDetik = ((int) $row->target_selesai_jam) * 3600;
        $selesaiDetik = max(0, $createdAt->diffInSeconds(Carbon::parse($tanggalSelesaiRaw), false));

        return [
            'met' => $selesaiDetik <= $targetSelesaiDetik,
            'durasi_jam' => $selesaiDetik / 3600,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $kategoriMap
     * @param  array<string, int|float>  $summary
     * @return array{charts: array<string, mixed>, kategoriDetail: array<int, array<string, mixed>>}
     */
    protected function buildKategoriChartAndDetail(array $kategoriMap, array $summary): array
    {
        $totalTerukur = (int) $summary['total_terukur'];
        $hasData = $totalTerukur > 0;
        $memenuhiSelesai = (int) $summary['memenuhi_selesai'];
        $melewatiSelesai = (int) $summary['melewati_selesai'];
        $barLabels = [];
        $barResponPersen = [];
        $barSelesaiPersen = [];
        $barResponMeta = [];
        $barSelesaiMeta = [];
        $kategoriDetail = [];

        foreach ($kategoriMap as $kat) {
            $katTotal = $kat['total_terukur'];
            $katResponPersen = $katTotal > 0 ? round(($kat['memenuhi_respon'] / $katTotal) * 100, 1) : 0.0;
            $katSelesaiPersen = $katTotal > 0 ? round(($kat['memenuhi_selesai'] / $katTotal) * 100, 1) : 0.0;

            $barLabels[] = $kat['nama_kategori'];
            $barResponPersen[] = $katResponPersen;
            $barSelesaiPersen[] = $katSelesaiPersen;
            $barResponMeta[] = [
                'memenuhi' => $kat['memenuhi_respon'],
                'total' => $katTotal,
                'target_jam' => $kat['target_respon_jam'],
            ];
            $barSelesaiMeta[] = [
                'memenuhi' => $kat['memenuhi_selesai'],
                'total' => $katTotal,
                'target_jam' => $kat['target_selesai_jam'],
            ];

            $kategoriDetail[] = array_merge($kat, [
                'respon_persen' => $katTotal > 0 ? $katResponPersen : null,
                'respon_label' => $katTotal > 0 ? $this->formatPersen($katResponPersen) : self::NO_DATA_LABEL,
                'selesai_persen' => $katTotal > 0 ? $katSelesaiPersen : null,
                'selesai_label' => $katTotal > 0 ? $this->formatPersen($katSelesaiPersen) : self::NO_DATA_LABEL,
            ]);
        }

        return [
            'charts' => [
                'has_data' => $hasData,
                'bar_per_kategori' => [
                    'labels' => $barLabels,
                    'respon_persen' => $barResponPersen,
                    'selesai_persen' => $barSelesaiPersen,
                    'respon_meta' => $barResponMeta,
                    'selesai_meta' => $barSelesaiMeta,
                ],
                'donat_penyelesaian' => [
                    'labels' => ['Memenuhi SLA', 'Melewati SLA'],
                    'data' => [$memenuhiSelesai, $melewatiSelesai],
                    'persen' => [
                        $hasData ? round(($memenuhiSelesai / $totalTerukur) * 100, 1) : 0.0,
                        $hasData ? round(($melewatiSelesai / $totalTerukur) * 100, 1) : 0.0,
                    ],
                ],
            ],
            'kategoriDetail' => $kategoriDetail,
        ];
    }

    /**
     * PBI-32: Ambil daftar laporan terlambat (status Diproses yang melewati target_selesai_jam)
     * secara terpaginasi (10 per halaman) dengan pengurutan dinamis (KF-32.1 s/d KF-32.8).
     */
    public function getTugasTerlambat(
        string $sortBy = 'keterlambatan',
        string $sortDir = 'desc',
        int $perPage = 10
    ): LengthAwarePaginator {
        $now = now();
        $nowSql = $now->toDateTimeString();
        $defaultTargetJam = SlaStandar::DEFAULT_TARGET_SELESAI_JAM;
        $targetJamExpr = "COALESCE(ss.target_selesai_jam, {$defaultTargetJam})";

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            $targetSelesaiExpr = "(l.created_at + ({$targetJamExpr} || ' hours')::interval)";
            $keterlambatanDetikExpr = "EXTRACT(EPOCH FROM (?::timestamp - {$targetSelesaiExpr}))";
        } elseif ($driver === 'sqlite') {
            $targetSelesaiExpr = "datetime(l.created_at, '+' || {$targetJamExpr} || ' hours')";
            $keterlambatanDetikExpr = "(strftime('%s', ?) - strftime('%s', {$targetSelesaiExpr}))";
        } else {
            $targetSelesaiExpr = "DATE_ADD(l.created_at, INTERVAL {$targetJamExpr} HOUR)";
            $keterlambatanDetikExpr = "TIMESTAMPDIFF(SECOND, {$targetSelesaiExpr}, ?)";
        }

        $direction = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $query = DB::table('laporan_kerusakan as l')
            ->join('kategori_infrastruktur as k', 'l.kategori_id', '=', 'k.id')
            ->join('kelurahan as kel', 'l.kelurahan_id', '=', 'kel.id')
            ->join('kecamatan as kec', 'kel.kecamatan_id', '=', 'kec.id')
            ->leftJoin(self::SLA_STANDAR_ALIAS, 'k.id', '=', 'ss.kategori_id')
            ->leftJoin('disposisi_penugasan as dp', 'l.id', '=', 'dp.laporan_id')
            ->leftJoin('users as p', 'dp.petugas_id', '=', 'p.id')
            ->select([
                'l.id',
                'l.nomor_tiket',
                'l.judul',
                'l.status',
                'l.created_at',
                'k.nama_kategori',
                'kel.nama_kelurahan',
                'kec.nama_kecamatan',
                'p.name as nama_petugas',
                DB::raw("{$targetJamExpr} as target_selesai_jam"),
                DB::raw("{$targetSelesaiExpr} as target_selesai_at"),
                DB::raw("{$keterlambatanDetikExpr} as keterlambatan_detik"),
            ])
            ->addBinding($nowSql, 'select')
            ->where('l.status', 'diproses')
            ->whereRaw("{$targetSelesaiExpr} < ?", [$nowSql]);

        if ($sortBy === 'tanggal_laporan') {
            $query->orderBy('l.created_at', $direction)
                ->orderByDesc('keterlambatan_detik');
        } elseif ($sortBy === 'kategori') {
            $query->orderBy('k.nama_kategori', $direction)
                ->orderByDesc('keterlambatan_detik');
        } else {
            // Default: keterlambatan terlama di atas (KF-32.3)
            $query->orderBy('keterlambatan_detik', $direction)
                ->orderBy('l.created_at', 'asc');
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        $paginator->setCollection(
            $paginator->getCollection()->map(function (object $row): object {
                $detik = max(0, (int) round((float) $row->keterlambatan_detik));
                $row->keterlambatan_detik = $detik;
                $row->lama_keterlambatan = $this->formatKeterlambatan($detik);
                $row->created_at_carbon = Carbon::parse($row->created_at);
                $row->target_selesai_carbon = Carbon::parse($row->target_selesai_at);

                return $row;
            })
        );

        return $paginator;
    }

    /**
     * Format durasi keterlambatan dalam hari dan jam (KF-32.2).
     */
    public function formatKeterlambatan(int $detik): string
    {
        $totalJam = intdiv(max(0, $detik), 3600);
        $hari = intdiv($totalJam, 24);
        $jam = $totalJam % 24;

        return "{$hari} hari {$jam} jam";
    }

    /**
     * Format persentase bersih (misal 80.0 -> "80%", 83.3 -> "83.3%").
     */
    private function formatPersen(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');

        return $formatted.'%';
    }
}

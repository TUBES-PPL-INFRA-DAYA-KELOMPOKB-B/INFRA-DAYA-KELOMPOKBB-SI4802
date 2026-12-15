<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SlaCapaianService
{
    private const DATE_FORMAT_SHORT = 'd M Y';

    private const LABEL_NO_DATA = 'Tidak ada data';

    private const PERIODE_DEFAULT = '30_hari';

    private const SLA_STANDAR_ALIAS = 'sla_standar as ss';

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
        $periodeKey = $periode ?: self::PERIODE_DEFAULT;

        if ($periodeKey === '7_hari') {
            $start = now()->subDays(6)->startOfDay();
            $end = now()->endOfDay();
            $label = '7 Hari Terakhir ('.$start->translatedFormat(self::DATE_FORMAT_SHORT).' – '.$end->translatedFormat(self::DATE_FORMAT_SHORT).')';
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

            $label = $start->translatedFormat(self::DATE_FORMAT_SHORT).' – '.$end->translatedFormat(self::DATE_FORMAT_SHORT);
        } else {
            $periodeKey = self::PERIODE_DEFAULT;
            $start = now()->subDays(29)->startOfDay();
            $end = now()->endOfDay();
            $label = '30 Hari Terakhir ('.$start->translatedFormat(self::DATE_FORMAT_SHORT).' – '.$end->translatedFormat(self::DATE_FORMAT_SHORT).')';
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
        $kategoriMap = $this->fetchKategoriMap();
        $laporanRows = $this->fetchLaporanTerukurRows($start, $end);
        $metrics = $this->evaluateLaporanRows($laporanRows, $kategoriMap);

        $totalTerukur = $metrics['total_terukur'];
        $hasData = $totalTerukur > 0;
        $capaianSelesaiPersen = $hasData ? round(($metrics['memenuhi_selesai'] / $totalTerukur) * 100, 1) : null;
        $capaianResponPersen = $hasData ? round(($metrics['memenuhi_respon'] / $totalTerukur) * 100, 1) : null;

        $kategoriBreakdown = $this->buildKategoriChartsAndDetail($kategoriMap);

        return [
            'periode' => [
                'key' => $periodeMeta['periode'] ?? self::PERIODE_DEFAULT,
                'tanggal_mulai' => $start->toDateString(),
                'tanggal_akhir' => $end->toDateString(),
                'label' => $periodeMeta['label'] ?? ($start->translatedFormat(self::DATE_FORMAT_SHORT).' – '.$end->translatedFormat(self::DATE_FORMAT_SHORT)),
            ],
            'ringkasan' => [
                'has_data' => $hasData,
                'total_terukur' => $totalTerukur,
                'memenuhi_sla' => $metrics['memenuhi_selesai'],
                'melewati_sla' => $metrics['melewati_selesai'],
                'capaian_persen' => $capaianSelesaiPersen,
                'capaian_label' => $capaianSelesaiPersen !== null ? $this->formatPersen($capaianSelesaiPersen) : self::LABEL_NO_DATA,
                'memenuhi_respon' => $metrics['memenuhi_respon'],
                'melewati_respon' => $metrics['melewati_respon'],
                'capaian_respon_persen' => $capaianResponPersen,
                'capaian_respon_label' => $capaianResponPersen !== null ? $this->formatPersen($capaianResponPersen) : self::LABEL_NO_DATA,
                'rata_rata_respon_jam' => $metrics['count_durasi_respon'] > 0
                    ? round($metrics['total_durasi_respon_jam'] / $metrics['count_durasi_respon'], 1)
                    : 0.0,
                'rata_rata_selesai_jam' => $metrics['count_durasi_selesai'] > 0
                    ? round($metrics['total_durasi_selesai_jam'] / $metrics['count_durasi_selesai'], 1)
                    : 0.0,
            ],
            'charts' => [
                'has_data' => $hasData,
                'bar_per_kategori' => $kategoriBreakdown['bar_per_kategori'],
                'donat_penyelesaian' => [
                    'labels' => ['Memenuhi SLA', 'Melewati SLA'],
                    'data' => [$metrics['memenuhi_selesai'], $metrics['melewati_selesai']],
                    'persen' => [
                        $hasData ? round(($metrics['memenuhi_selesai'] / $totalTerukur) * 100, 1) : 0.0,
                        $hasData ? round(($metrics['melewati_selesai'] / $totalTerukur) * 100, 1) : 0.0,
                    ],
                ],
            ],
            'kategori_detail' => $kategoriBreakdown['kategori_detail'],
        ];
    }

    /**
     * Ambil daftar kategori beserta target SLA default/terkonfigurasi sebagai map awal.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchKategoriMap(): array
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
     * Ambil baris laporan terukur (status diproses/selesai) beserta disposisi, hasil perbaikan, dan SLA.
     */
    private function fetchLaporanTerukurRows(Carbon $start, Carbon $end): \Illuminate\Support\Collection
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
     * Evaluasi setiap baris laporan terhadap target respons dan penyelesaian serta akumulasi per kategori.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $laporanRows
     * @param  array<int, array<string, mixed>>  $kategoriMap
     * @return array<string, int|float>
     */
    private function evaluateLaporanRows(\Illuminate\Support\Collection $laporanRows, array &$kategoriMap): array
    {
        $metrics = [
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
            $metrics['total_terukur']++;
            $createdAt = Carbon::parse($row->created_at);

            $responEval = $this->evaluateSlaDuration(
                $createdAt,
                $row->tanggal_disposisi,
                ((int) $row->target_respon_jam) * 3600
            );
            $this->accumulateDurationMetric($metrics, 'respon', $responEval);

            $tanggalSelesaiRaw = $row->status === 'selesai'
                ? ($row->hasil_tanggal_selesai ?? $row->laporan_selesai_at ?? $row->disposisi_tanggal_selesai)
                : null;
            $selesaiEval = $this->evaluateSlaDuration(
                $createdAt,
                $tanggalSelesaiRaw,
                ((int) $row->target_selesai_jam) * 3600
            );
            $this->accumulateDurationMetric($metrics, 'selesai', $selesaiEval);

            $this->accumulateKategoriStats($kategoriMap, $row->kategori_id, $responEval['met'], $selesaiEval['met']);
        }

        return $metrics;
    }

    /**
     * Evaluasi apakah sebuah timestamp target terpenuhi dalam batas detik SLA.
     *
     * @return array{met: bool, durasi_jam: float|null}
     */
    private function evaluateSlaDuration(Carbon $createdAt, ?string $targetRaw, int $targetDetik): array
    {
        if ($targetRaw === null) {
            return ['met' => false, 'durasi_jam' => null];
        }

        $targetAt = Carbon::parse($targetRaw);
        $durasiDetik = max(0, $createdAt->diffInSeconds($targetAt, false));

        return [
            'met' => $durasiDetik <= $targetDetik,
            'durasi_jam' => $durasiDetik / 3600,
        ];
    }

    /**
     * Akumulasi metrik pemenuhan dan durasi rata-rata SLA (respon / selesai).
     *
     * @param  array<string, int|float>  $metrics
     * @param  array{met: bool, durasi_jam: float|null}  $eval
     */
    private function accumulateDurationMetric(array &$metrics, string $type, array $eval): void
    {
        if ($eval['durasi_jam'] !== null) {
            $metrics['total_durasi_'.$type.'_jam'] += $eval['durasi_jam'];
            $metrics['count_durasi_'.$type]++;
        }

        $bucket = $eval['met'] ? 'memenuhi_'.$type : 'melewati_'.$type;
        $metrics[$bucket]++;
    }

    /**
     * Akumulasi statistik pemenuhan SLA ke map kategori.
     *
     * @param  array<int, array<string, mixed>>  $kategoriMap
     */
    private function accumulateKategoriStats(
        array &$kategoriMap,
        int|string|null $kategoriId,
        bool $isResponMet,
        bool $isSelesaiMet
    ): void {
        if ($kategoriId === null || ! isset($kategoriMap[$kategoriId])) {
            return;
        }

        $kategoriMap[$kategoriId]['total_terukur']++;
        $kategoriMap[$kategoriId][$isResponMet ? 'memenuhi_respon' : 'melewati_respon']++;
        $kategoriMap[$kategoriId][$isSelesaiMet ? 'memenuhi_selesai' : 'melewati_selesai']++;
    }

    /**
     * Susun dataset grafik batang per kategori dan rincian tabel kategori.
     *
     * @param  array<int, array<string, mixed>>  $kategoriMap
     * @return array{bar_per_kategori: array<string, mixed>, kategori_detail: array<int, array<string, mixed>>}
     */
    private function buildKategoriChartsAndDetail(array $kategoriMap): array
    {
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
                'respon_label' => $katTotal > 0 ? $this->formatPersen($katResponPersen) : self::LABEL_NO_DATA,
                'selesai_persen' => $katTotal > 0 ? $katSelesaiPersen : null,
                'selesai_label' => $katTotal > 0 ? $this->formatPersen($katSelesaiPersen) : self::LABEL_NO_DATA,
            ]);
        }

        return [
            'bar_per_kategori' => [
                'labels' => $barLabels,
                'respon_persen' => $barResponPersen,
                'selesai_persen' => $barSelesaiPersen,
                'respon_meta' => $barResponMeta,
                'selesai_meta' => $barSelesaiMeta,
            ],
            'kategori_detail' => $kategoriDetail,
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
            ->leftJoin('sla_standar as ss', 'k.id', '=', 'ss.kategori_id')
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

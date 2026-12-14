<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardKecamatanKpiService
{
    /**
     * PBI-35: Ambil data Tabel Ranking Kecamatan berdasarkan jumlah laporan kerusakan.
     * Dimulai dari tabel kecamatan dengan LEFT JOIN ke kelurahan & laporan_kerusakan
     * agar kecamatan tanpa laporan tetap tampil dengan jumlah 0.
     * Operasi murni READ-ONLY berbasis created_at.
     *
     * @return array<string, mixed>
     */
    public function getKecamatanRankingData(?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        [$start, $end] = DashboardFilterValidator::parseDateRange($tanggalMulai, $tanggalAkhir);
        $rows = $this->queryKecamatanCounts($start, $end);

        $totalLaporan = (int) $rows->sum('jumlah_aduan');
        $isEmpty = $totalLaporan === 0;

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'total_kecamatan' => $rows->count(),
            'total_laporan' => $totalLaporan,
            'is_empty' => $isEmpty,
            'items' => $isEmpty ? [] : $this->mapRankedItems($rows),
        ];
    }

    /**
     * PBI-36: Ambil data Indikator KPI Dinas (Jumlah Laporan Masuk, Jumlah Selesai,
     * Persentase Penyelesaian, status ketentuan SLA, dan Distribusi Aduan 30 Kecamatan).
     * Menggunakan ulang logika agregasi wilayah PBI-35 agar angka per kecamatan 100% konsisten.
     *
     * @return array<string, mixed>
     */
    public function getKpiDinasData(?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        [$start, $end] = DashboardFilterValidator::parseDateRange($tanggalMulai, $tanggalAkhir);
        $summary = $this->queryStatusSummary($start, $end);

        $jumlahMasuk = (int) ($summary->total_masuk ?? 0);
        $jumlahSelesai = (int) ($summary->total_selesai ?? 0);
        $isEmpty = $jumlahMasuk === 0;
        $persentase = $isEmpty ? null : round(($jumlahSelesai / $jumlahMasuk) * 100, 1);

        $ranking = $this->getKecamatanRankingData($tanggalMulai, $tanggalAkhir);

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'is_empty' => $isEmpty,
            'jumlah_masuk' => $jumlahMasuk,
            'jumlah_selesai' => $jumlahSelesai,
            'jumlah_menunggu' => (int) ($summary->total_menunggu ?? 0),
            'jumlah_diproses' => (int) ($summary->total_diproses ?? 0),
            'jumlah_ditolak' => (int) ($summary->total_ditolak ?? 0),
            'persentase_penyelesaian' => $persentase,
            'persentase_penyelesaian_label' => $this->formatPercentage($persentase),
            // Bagian 0: Ketentuan SLA belum ditetapkan — tidak menampilkan angka SLA
            'sla_configured' => false,
            'sla_persentase' => null,
            'sla_pesan' => 'Ketentuan SLA belum ditetapkan.',
            'distribusi_kecamatan' => $this->buildDistribusiPayload($ranking),
        ];
    }

    private function queryKecamatanCounts(?Carbon $start, ?Carbon $end): Collection
    {
        return DB::table('kecamatan as kec')
            ->leftJoin('kelurahan as kel', 'kel.kecamatan_id', '=', 'kec.id')
            ->leftJoin('laporan_kerusakan as lap', function ($join) use ($start, $end) {
                $join->on('lap.kelurahan_id', '=', 'kel.id');
                if ($start !== null && $end !== null) {
                    $join->where('lap.created_at', '>=', $start)
                        ->where('lap.created_at', '<=', $end);
                }
            })
            ->select(
                'kec.id as kecamatan_id',
                'kec.kode_kecamatan',
                'kec.nama_kecamatan',
                DB::raw('COUNT(DISTINCT lap.id) as jumlah_aduan')
            )
            ->groupBy('kec.id', 'kec.kode_kecamatan', 'kec.nama_kecamatan')
            ->orderByDesc('jumlah_aduan')
            ->orderBy('kec.nama_kecamatan', 'asc')
            ->get();
    }

    public function queryStatusSummary(?Carbon $start = null, ?Carbon $end = null): ?object
    {
        return DB::table('laporan_kerusakan')
            ->when($start !== null, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('created_at', '<=', $end))
            ->selectRaw('COUNT(id) as total_masuk')
            ->selectRaw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as total_selesai")
            ->selectRaw("SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) as total_menunggu")
            ->selectRaw("SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as total_diproses")
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as total_ditolak")
            ->first();
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function mapRankedItems(Collection $rows): array
    {
        return $rows->values()->map(fn (object $row, int $index): array => [
            'ranking' => $index + 1,
            'kecamatan_id' => (int) $row->kecamatan_id,
            'kode_kecamatan' => (string) $row->kode_kecamatan,
            'nama_kecamatan' => (string) $row->nama_kecamatan,
            'jumlah_aduan' => (int) $row->jumlah_aduan,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $ranking
     * @return array<string, mixed>
     */
    private function buildDistribusiPayload(array $ranking): array
    {
        return [
            'total_kecamatan' => $ranking['total_kecamatan'],
            'total_distribusi' => $ranking['total_laporan'],
            'labels' => array_column($ranking['items'], 'nama_kecamatan'),
            'data' => array_column($ranking['items'], 'jumlah_aduan'),
            'items' => $ranking['items'],
        ];
    }

    private function formatPercentage(?float $value): string
    {
        if ($value === null) {
            return '-';
        }

        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.').'%';
    }
}

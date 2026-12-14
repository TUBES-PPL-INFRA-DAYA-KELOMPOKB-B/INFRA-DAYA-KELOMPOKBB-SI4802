<?php

namespace App\Support\Sla;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Repositori query SQL terindeks untuk metrik capaian SLA dan tugas terlambat.
 */
class SlaQueryRepository
{
    /**
     * @return Collection<int, object>
     */
    public function fetchKategoriTargets(): Collection
    {
        $query = KategoriInfrastruktur::query();
        $query->leftJoin('sla_standar as ss', 'kategori_infrastruktur.id', '=', 'ss.kategori_id');
        $query->select([
            'kategori_infrastruktur.id',
            'kategori_infrastruktur.nama_kategori',
            DB::raw($this->targetResponSql()),
            DB::raw($this->targetSelesaiSql()),
        ]);
        $query->orderBy('kategori_infrastruktur.nama_kategori');

        return $query->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function fetchMeasuredLaporanRows(Carbon $start, Carbon $end): Collection
    {
        $query = DB::table('laporan_kerusakan as l');
        $this->applySharedSlaJoins($query, 'l.kategori_id');
        $query->leftJoin('hasil_perbaikan as hp', 'dp.id', '=', 'hp.disposisi_id');
        $query->select([
            'l.id',
            'l.kategori_id',
            'l.status',
            'l.created_at',
            'l.selesai_at as laporan_selesai_at',
            'dp.tanggal_disposisi',
            'dp.tanggal_selesai as disposisi_tanggal_selesai',
            'hp.tanggal_selesai as hasil_tanggal_selesai',
            DB::raw($this->targetResponSql()),
            DB::raw($this->targetSelesaiSql()),
        ]);
        $query->whereIn('l.status', ['diproses', 'selesai']);
        $query->whereBetween('l.created_at', [$start, $end]);

        return $query->get();
    }

    public function paginateLateTasks(string $sortBy, string $sortDir, int $perPage): LengthAwarePaginator
    {
        $nowSql = now()->toDateTimeString();
        $targetJamExpr = $this->targetSelesaiExpr();
        [$targetSelesaiExpr, $keterlambatanExpr] = $this->lateDeadlineExpressions($targetJamExpr);

        $query = DB::table('laporan_kerusakan as l');
        $this->applyLateTaskJoins($query);
        $query->select($this->lateTaskColumns($targetJamExpr, $targetSelesaiExpr, $keterlambatanExpr));
        $query->addBinding($nowSql, 'select');
        $query->where('l.status', 'diproses');
        $query->whereRaw("{$targetSelesaiExpr} < ?", [$nowSql]);

        $this->applyLateTaskSorting($query, $sortBy, $sortDir);

        $paginator = $query->paginate($perPage);

        return $paginator->withQueryString();
    }

    protected function applySharedSlaJoins(Builder $query, string $kategoriColumn): void
    {
        $query->leftJoin('disposisi_penugasan as dp', 'l.id', '=', 'dp.laporan_id');
        $query->leftJoin('sla_standar as ss', $kategoriColumn, '=', 'ss.kategori_id');
    }

    protected function applyLateTaskJoins(Builder $query): void
    {
        $query->join('kategori_infrastruktur as k', 'l.kategori_id', '=', 'k.id');
        $query->join('kelurahan as kel', 'l.kelurahan_id', '=', 'kel.id');
        $query->join('kecamatan as kec', 'kel.kecamatan_id', '=', 'kec.id');
        $this->applySharedSlaJoins($query, 'k.id');
        $query->leftJoin('users as p', 'dp.petugas_id', '=', 'p.id');
    }

    /**
     * @return array<int, mixed>
     */
    protected function lateTaskColumns(string $targetJamExpr, string $targetSelesaiExpr, string $keterlambatanExpr): array
    {
        return [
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
            DB::raw("{$keterlambatanExpr} as keterlambatan_detik"),
        ];
    }

    protected function applyLateTaskSorting(Builder $query, string $sortBy, string $sortDir): void
    {
        $direction = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'tanggal_laporan') {
            $query->orderBy('l.created_at', $direction);
            $query->orderByDesc('keterlambatan_detik');

            return;
        }

        if ($sortBy === 'kategori') {
            $query->orderBy('k.nama_kategori', $direction);
            $query->orderByDesc('keterlambatan_detik');

            return;
        }

        $query->orderBy('keterlambatan_detik', $direction);
        $query->orderBy('l.created_at', 'asc');
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function lateDeadlineExpressions(string $targetJamExpr): array
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $target = "(l.created_at + ({$targetJamExpr} || ' hours')::interval)";

            return [$target, "EXTRACT(EPOCH FROM (?::timestamp - {$target}))"];
        }

        if ($driver === 'sqlite') {
            $target = "datetime(l.created_at, '+' || {$targetJamExpr} || ' hours')";

            return [$target, "(strftime('%s', ?) - strftime('%s', {$target}))"];
        }

        $target = "DATE_ADD(l.created_at, INTERVAL {$targetJamExpr} HOUR)";

        return [$target, "TIMESTAMPDIFF(SECOND, {$target}, ?)"];
    }

    protected function targetResponSql(): string
    {
        $default = SlaStandar::DEFAULT_TARGET_RESPON_JAM;

        return "COALESCE(ss.target_respon_jam, {$default}) as target_respon_jam";
    }

    protected function targetSelesaiExpr(): string
    {
        $default = SlaStandar::DEFAULT_TARGET_SELESAI_JAM;

        return "COALESCE(ss.target_selesai_jam, {$default})";
    }

    protected function targetSelesaiSql(): string
    {
        return $this->targetSelesaiExpr().' as target_selesai_jam';
    }
}


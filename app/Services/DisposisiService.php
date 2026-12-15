<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DisposisiService
{
    private const RELASI_DAFTAR = [
        'laporan.kategori', 'laporan.kelurahan.kecamatan',
        'laporan.warga', 'petugas', 'admin',
    ];

    /**
     * Generate format nomor surat perintah tugas (SPT) unik: SPT-YYYYMMDD-XXXX
     */
    public function generateNomorSuratTugas(): string
    {
        $datePrefix = Carbon::now()->format('Ymd');
        $prefix = "SPT-{$datePrefix}-";

        return DB::transaction(function () use ($prefix) {
            $lastSurat = DisposisiPenugasan::where('nomor_surat_tugas', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderBy('nomor_surat_tugas', 'desc')
                ->value('nomor_surat_tugas');

            $lastNumber = (int) substr((string) $lastSurat, -4);

            return $prefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Mengambil daftar disposisi dengan filter.
     */
    public function getPaginatedDisposisi(
        ?string $search = null,
        ?string $statusPenugasan = null,
        ?int $petugasId = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = DisposisiPenugasan::with(self::RELASI_DAFTAR);
        if ($search) {
            $pattern = "%{$search}%";
            $query->where(function ($match) use ($pattern) {
                $match->where('nomor_surat_tugas', 'like', $pattern)
                    ->orWhereHas('laporan', fn ($laporan) =>
                        $laporan->whereAny(['nomor_tiket', 'judul'], 'like', $pattern))
                    ->orWhereRelation('petugas', 'name', 'like', $pattern);
            });
        }
        if ($statusPenugasan) {
            $query->where('status_penugasan', $statusPenugasan);
        }
        if ($petugasId) {
            $query->where('petugas_id', $petugasId);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    /**
     * Mengambil daftar laporan berstatus 'diproses' yang belum memiliki disposisi petugas.
     */
    public function getLaporanSiapDisposisi(?string $search = null): Collection
    {
        $query = LaporanKerusakan::with(['kelurahan.kecamatan', 'kategori', 'warga'])
            ->siapDisposisi();

        if ($search) {
            $query->whereAny(['nomor_tiket', 'judul'], 'like', "%{$search}%");
        }

        return $query
            ->orderByRaw("CASE WHEN prioritas = 'tinggi' THEN 1 WHEN prioritas = 'sedang' THEN 2 ELSE 3 END")
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Mengambil daftar petugas aktif.
     */
    public function getPetugasAktif(): Collection
    {
        return User::petugasAktif()->orderBy('name')->get();
    }

    /**
     * Menerbitkan disposisi penugasan baru.
     */
    public function createDisposisi(
        int $laporanId,
        int $adminId,
        int $petugasId,
        ?string $tenggatWaktu,
        string $catatanInstruksi,
        ?string $tanggalDisposisi = null
    ): DisposisiPenugasan {
        return \App\Support\TransaksiPenugasan::jalankan(function () use ($laporanId, $adminId, $petugasId, $tenggatWaktu, $catatanInstruksi) {
            // Validasi instruksi: wajib mengandung sekurangnya satu karakter nonspasi (AC16-09)
            if (trim($catatanInstruksi) === '') {
                throw new \InvalidArgumentException('Instruksi wajib mengandung sekurangnya satu karakter nonspasi.');
            }

            // Validasi laporan & kunci row untuk mencegah disposisi ganda (AC16-12, AC16-13)
            $laporan = $this->kunciLaporanSiap($laporanId);
            $petugas = $this->kunciPetugasAktif($petugasId);

            // Tanggal disposisi ditetapkan server (PRD 4.4 DATETIME, AC16-11)
            $tanggalDisposisiServer = Carbon::now();

            $deadline = $tenggatWaktu ? Carbon::parse($tenggatWaktu) : null;
            if ($deadline && $deadline->lt($tanggalDisposisiServer->toDateString())) {
                throw new \InvalidArgumentException('Tenggat waktu pelaksanaan tidak boleh lebih awal dari tanggal disposisi.');
            }

            $nomorSurat = $this->generateNomorSuratTugas();

            $disposisi = DisposisiPenugasan::create([
                'nomor_surat_tugas' => $nomorSurat,
                'laporan_id' => $laporan->id,
                'admin_id' => $adminId,
                'petugas_id' => $petugas->id,
                'tanggal_disposisi' => $tanggalDisposisiServer,
                'tenggat_waktu' => $tenggatWaktu ?: null,
                'catatan_instruksi' => $catatanInstruksi,
                'status_penugasan' => 'ditugaskan',
            ]);

            $tenggatFormat = $deadline ? ' Tenggat waktu: ' . $deadline->translatedFormat('d F Y') . '.' : '';
            RiwayatStatus::create([
                'laporan_id' => $laporan->id,
                'user_id' => $adminId,
                'status' => 'diproses',
                'keterangan' => "Surat Perintah Tugas ({$nomorSurat}) diterbitkan untuk petugas {$petugas->name}.{$tenggatFormat}",
            ]);

            return $disposisi;
        });
    }

    /**
     * Mengambil detail disposisi lengkap beserta relasinya.
     */
    public function findDisposisi(int $id): DisposisiPenugasan
    {
        return DisposisiPenugasan::with([
            ...self::RELASI_DAFTAR,
            'laporan.riwayatStatus.user',
        ])->findOrFail($id);
    }

    private function kunciLaporanSiap(int $laporanId): LaporanKerusakan
    {
        $laporan = LaporanKerusakan::lockForUpdate()->find($laporanId);

        if (! $laporan) {
            throw new \InvalidArgumentException('Laporan kerusakan tidak ditemukan.');
        }

        if ($laporan->status !== 'diproses') {
            throw new \InvalidArgumentException('Hanya laporan yang telah disetujui (status diproses) yang dapat didisposisikan.');
        }

        if ($laporan->disposisi()->exists()) {
            throw new \InvalidArgumentException('Laporan ini sudah memiliki disposisi penugasan aktif.');
        }
        return $laporan;
    }

    private function kunciPetugasAktif(int $petugasId): User
    {
        $petugas = User::where('id', $petugasId)->lockForUpdate()->first();

        if (! $petugas) {
            throw new \InvalidArgumentException('Petugas yang dipilih tidak ditemukan.');
        }

        if (! $petugas->isPetugas()) {
            throw new \InvalidArgumentException('Pengguna yang dipilih bukan merupakan petugas lapangan.');
        }

        if (! $petugas->is_active) {
            throw new \InvalidArgumentException('Petugas yang dipilih sedang tidak aktif.');
        }
        return $petugas;
    }
}
